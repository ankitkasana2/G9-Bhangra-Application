#!/bin/bash

# Enable buildConfig for all packages that use buildConfigField
echo "--- Fixing BuildConfig ---"
files=$(find node_modules -name "build.gradle" -path "*/android/build.gradle" -exec grep -l "buildConfigField" {} +)
for f in $files; do
    if ! grep -q "buildConfig = true" "$f" && ! grep -q "buildConfig true" "$f"; then
        echo "  Fixing $f (enabling buildConfig)"
        sed -i.bak '/defaultConfig {/i\
    buildFeatures {\
        buildConfig = true\
    }\
' "$f"
    fi
done

# Add namespace for all packages missing it (AGP 8+ requirement)
echo "--- Fixing Namespaces ---"
manifests=$(find node_modules -name "AndroidManifest.xml" -path "*/android/src/main/AndroidManifest.xml")
for m in $manifests; do
    dir=$(dirname $(dirname $(dirname $(dirname "$m"))))
    bg="$dir/android/build.gradle"
    if [ -f "$bg" ] && ! grep -q "namespace" "$bg"; then
        # Use more robust extraction for package name
        pkg=$(grep -o 'package="[^"]*"' "$m" | head -n 1 | sed 's/package="//;s/"//' | tr -d '[:space:]')
        
        # known overrides if manifest is missing package or hard to parse
        if [[ "$dir" == *"react-native-video"* ]]; then pkg="com.brentvatne.react"; fi
        
        if [ -n "$pkg" ]; then
            echo "  Fixing $bg (namespace $pkg)"
            sed -i.bak "/android {/a\\
    namespace \"$pkg\"
" "$bg"
        fi
    fi
done

# Cleanup
find node_modules -name "*.gradle.bak" -delete
echo "--- All fixes applied ---"
