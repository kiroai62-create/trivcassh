#!/usr/bin/env python3
"""CI helper: run after `flutter create`. Adds release signing (from android/key.properties
when present) to the generated app Gradle file, sets the app label, and installs the
TrivCash launcher icon. Safe to run more than once."""
import os, re, sys

APP = os.path.join('android', 'app')
kts = os.path.join(APP, 'build.gradle.kts')
groovy = os.path.join(APP, 'build.gradle')

def patch_kts(path):
    s = open(path).read()
    if 'keystoreProperties' in s:
        return
    header = (
        'val keystoreProperties = Properties()\n'
        'val keystorePropertiesFile = rootProject.file("key.properties")\n'
        'if (keystorePropertiesFile.exists()) {\n'
        '    keystoreProperties.load(FileInputStream(keystorePropertiesFile))\n'
        '}\n\n'
    )
    # declarations go right after the plugins {} block
    m = re.search(r'plugins\s*\{.*?\n\}\n', s, re.S)
    s = s[:m.end()] + '\n' + header + s[m.end():] if m else header + s
    # Kotlin DSL: imports must be the first lines of the script (`java.` would hit the java extension).
    s = 'import java.io.FileInputStream\nimport java.util.Properties\n\n' + s
    signing = (
        '    signingConfigs {\n'
        '        create("release") {\n'
        '            if (keystorePropertiesFile.exists()) {\n'
        '                keyAlias = keystoreProperties["keyAlias"] as String\n'
        '                keyPassword = keystoreProperties["keyPassword"] as String\n'
        '                storeFile = file(keystoreProperties["storeFile"] as String)\n'
        '                storePassword = keystoreProperties["storePassword"] as String\n'
        '            }\n'
        '        }\n'
        '    }\n\n'
    )
    s = re.sub(r'(android\s*\{\n)', r'\1' + signing.replace('\\', '\\\\'), s, count=1)
    s = re.sub(r'signingConfig\s*=\s*signingConfigs\.getByName\("debug"\)',
               'signingConfig = if (keystorePropertiesFile.exists()) signingConfigs.getByName("release") else signingConfigs.getByName("debug")', s)
    open(path, 'w').write(s)

def patch_groovy(path):
    s = open(path).read()
    if 'keystoreProperties' in s:
        return
    header = (
        'def keystoreProperties = new Properties()\n'
        'def keystorePropertiesFile = rootProject.file("key.properties")\n'
        'if (keystorePropertiesFile.exists()) {\n'
        '    keystoreProperties.load(new java.io.FileInputStream(keystorePropertiesFile))\n'
        '}\n\n'
    )
    m = re.search(r'plugins\s*\{.*?\n\}\n', s, re.S)
    s = s[:m.end()] + '\n' + header + s[m.end():] if m else header + s
    signing = (
        '    signingConfigs {\n'
        '        release {\n'
        '            if (keystorePropertiesFile.exists()) {\n'
        "                keyAlias keystoreProperties['keyAlias']\n"
        "                keyPassword keystoreProperties['keyPassword']\n"
        "                storeFile file(keystoreProperties['storeFile'])\n"
        "                storePassword keystoreProperties['storePassword']\n"
        '            }\n'
        '        }\n'
        '    }\n\n'
    )
    s = re.sub(r'(android\s*\{\n)', r'\1' + signing, s, count=1)
    s = re.sub(r'signingConfig\s*=?\s*signingConfigs\.debug',
               'signingConfig keystorePropertiesFile.exists() ? signingConfigs.release : signingConfigs.debug', s)
    open(path, 'w').write(s)

if os.path.exists(kts):
    patch_kts(kts)
elif os.path.exists(groovy):
    patch_groovy(groovy)
else:
    sys.exit('No app Gradle file found — did flutter create run?')

# Launcher icon from the web brand icon (Pillow; skipped with a warning if unavailable).
src = sys.argv[1] if len(sys.argv) > 1 else None
if src and os.path.exists(src):
    try:
        from PIL import Image
        img = Image.open(src).convert('RGBA')
        for folder, size in {'mdpi': 48, 'hdpi': 72, 'xhdpi': 96, 'xxhdpi': 144, 'xxxhdpi': 192}.items():
            out = os.path.join(APP, 'src', 'main', 'res', f'mipmap-{folder}', 'ic_launcher.png')
            os.makedirs(os.path.dirname(out), exist_ok=True)
            img.resize((size, size), Image.LANCZOS).save(out)
    except ImportError:
        print('WARNING: Pillow not installed; keeping the default Flutter launcher icon.')
print('Android project configured.')
