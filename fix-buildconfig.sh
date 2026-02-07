#!/bin/bash

# List of packages that need the buildConfig feature enabled
packages=(
  "react-native-image-picker"
  "react-native-maps"
  "react-native-reanimated"
  "react-native-document-picker"
  "react-native-webview"
  "@react-native-picker/picker"
  "react-native-safe-area-context"
  "@react-native-community/checkbox"
  "react-native-vector-icons"
  "react-native-date-picker"
  "react-native-screens"
  "react-native-gesture-handler"
  "@react-native-async-storage/async-storage"
)

for package in "${packages[@]}"; do
  build_gradle="node_modules/$package/android/build.gradle"
  
  if [ -f "$build_gradle" ]; then
    echo "Processing $package..."
    
    # Check if buildFeatures already exists
    if grep -q "buildFeatures" "$build_gradle"; then
      echo "  buildFeatures already exists, skipping..."
    else
      # Add buildFeatures before defaultConfig
      sed -i.bak '/defaultConfig {/i\
    buildFeatures {\
        buildConfig = true\
    }\
' "$build_gradle"
      echo "  ✓ Added buildFeatures"
    fi
  else
    echo "  ✗ File not found: $build_gradle"
  fi
done

echo "Done!"
