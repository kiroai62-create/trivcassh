import 'package:flutter/material.dart';

import '../models/paginated.dart';
import 'async_views.dart';

typedef PageFetcher<T> = Future<Paginated<T>> Function(int page);

/// Infinite-scrolling list for paginated endpoints with pull-to-refresh,
/// loading, error (with retry + request id) and empty states.
///
/// Give it a new [Key] to force a full reload from page 1.
class PaginatedListView<T> extends StatefulWidget {
  const PaginatedListView({
    super.key,
    required this.fetch,
    required this.itemBuilder,
    required this.empty,
    this.padding = const EdgeInsets.fromLTRB(16, 8, 16, 96),
    this.separator = const SizedBox(height: 12),
    this.header,
  });

  final PageFetcher<T> fetch;
  final Widget Function(BuildContext context, T item) itemBuilder;
  final Widget empty;
  final EdgeInsetsGeometry padding;
  final Widget separator;

  /// Optional widget shown above the first item (scrolls with the list).
  final Widget? header;

  @override
  State<PaginatedListView<T>> createState() => _PaginatedListViewState<T>();
}

class _PaginatedListViewState<T> extends State<PaginatedListView<T>> {
  final _items = <T>[];
  final _scroll = ScrollController();
  int _page = 0;
  bool _hasMore = true;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_onScroll);
    _loadNext();
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scroll.hasClients) return;
    if (_scroll.position.extentAfter < 400) _loadNext();
  }

  Future<void> _loadNext() async {
    if (_loading || !_hasMore) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final page = await widget.fetch(_page + 1);
      if (!mounted) return;
      setState(() {
        _items.addAll(page.items);
        _page = page.currentPage;
        _hasMore = page.hasMore && page.items.isNotEmpty;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _refresh() async {
    setState(() {
      _items.clear();
      _page = 0;
      _hasMore = true;
      _error = null;
    });
    await _loadNext();
  }

  @override
  Widget build(BuildContext context) {
    // First page states.
    if (_items.isEmpty) {
      Widget body;
      if (_loading) {
        body = const LoadingView();
      } else if (_error != null) {
        body = ErrorView(error: _error!, onRetry: _loadNext);
      } else {
        body = widget.empty;
      }
      return RefreshIndicator(
        onRefresh: _refresh,
        child: LayoutBuilder(
          builder: (context, constraints) => SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Column(
                children: [
                  if (widget.header != null) widget.header!,
                  SizedBox(
                    height: widget.header == null ? constraints.maxHeight : null,
                    child: widget.header == null ? body : Padding(padding: const EdgeInsets.only(top: 32), child: body),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    }

    final hasHeader = widget.header != null;
    final footerCount = (_loading || _error != null || _hasMore) ? 1 : 0;
    final count = _items.length + footerCount + (hasHeader ? 1 : 0);

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.separated(
        controller: _scroll,
        physics: const AlwaysScrollableScrollPhysics(),
        padding: widget.padding,
        itemCount: count,
        separatorBuilder: (_, __) => widget.separator,
        itemBuilder: (context, index) {
          var i = index;
          if (hasHeader) {
            if (i == 0) return widget.header!;
            i -= 1;
          }
          if (i < _items.length) return widget.itemBuilder(context, _items[i]);
          if (_error != null) {
            return ErrorView(error: _error!, onRetry: _loadNext, compact: true);
          }
          if (!_loading && _hasMore) {
            // Short first page that doesn't fill the screen: fetch the next one.
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (mounted) _loadNext();
            });
          }
          return const Padding(
            padding: EdgeInsets.all(16),
            child: Center(child: CircularProgressIndicator()),
          );
        },
      ),
    );
  }
}
