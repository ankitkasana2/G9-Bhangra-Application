#!/bin/bash

# Function to extract package name from AndroidManifest.xml
get_package_name() {
    local manifest_file="$1"
    grep -oP 'package="\K[^"]+' "$manifest_file" 2>/dev/null || echo ""
}

# Function to check if namespace already exists in build.gradle
has_namespace() {
    local build_gradle="$1"
    grep -q "namespace" "$build_gradle" 2>/dev/null
}

# Function to add namespace to build.gradle
add_namespace() {
    local build_gradle="$1"
    local namespace="$2"
    
    if [ -z "$namespace" ]; then
        echo "  ✗ No package name found in AndroidManifest.xml"
        return 1
    fi
    
    # Add namespace after "android {" line
    sed -i.bak "/^android {/a\\
    namespace \"$namespace\"
" "$build_gradle"
    
    echo "  ✓ Added namespace: $namespace"
}

# Find all AndroidManifest.xml files
manifests=$(find node_modules -name "AndroidManifest.xml" -path "*/android/src/main/AndroidManifest.xml")

for manifest in $manifests; do
    # Get the package directory
    package_dir=$(dirname $(dirname $(dirname $(dirname "$manifest"))))
    package_name=$(basename "$package_dir")
    
    # Check if it's a scoped package
    if [[ "$package_dir" == *"@"* ]]; then
        scope=$(basename $(dirname "$package_dir"))
        package_name="$scope/$package_name"
    fi
    
    build_gradle="$package_dir/android/build.gradle"
    
    if [ ! -f "$build_gradle" ]; then
        continue
    fi
    
    echo "Processing $package_name..."
    
    if has_namespace "$build_gradle"; then
        echo "  namespace already exists, skipping..."
        continue
    fi
    
    # Get package name from manifest
    pkg=$(get_package_name "$manifest")
    
    if [ -n "$pkg" ]; then
        add_namespace "$build_gradle" "$pkg"
    else
        echo "  ✗ Could not extract package name"
    fi
done

echo "Done!"
