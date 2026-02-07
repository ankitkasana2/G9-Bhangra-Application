#!/bin/bash

# List of libraries that need buildConfig enabled
libraries=(
  "react-native-document-picker"
  "react-native-image-picker"
  "react-native-push-notification"
  "react-native-reanimated"
  "react-native-screens"
  "react-native-vector-icons"
  "react-native-video"
  "react-native-webview"
  "react-native-maps"
  "react-native-device-info"
  "@react-native-firebase/app"
  "@react-native-firebase/messaging"
)

for lib in "${libraries[@]}"; do
  gradle_file="node_modules/$lib/android/build.gradle"
  
  if [ -f "$gradle_file" ]; then
    echo "Processing $lib..."
    
    # Check if buildFeatures already exists
    if ! grep -q "buildFeatures" "$gradle_file"; then
      # Add buildFeatures after compileSdkVersion or buildToolsVersion
      sed -i.bak '/compileSdkVersion\|buildToolsVersion/a\
\
    buildFeatures {\
        buildConfig = true\
    }
' "$gradle_file"
      echo "  ✓ Added buildFeatures to $lib"
    else
      echo "  - buildFeatures already exists in $lib"
    fi
  else
    echo "  ✗ build.gradle not found for $lib"
  fi
done

echo "Done!"
