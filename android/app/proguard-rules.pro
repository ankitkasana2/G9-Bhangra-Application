# Add project specific ProGuard rules here.
# By default, the flags in this file are appended to flags specified
# in /usr/local/Cellar/android-sdk/24.3.3/tools/proguard/proguard-android.txt
# You can edit the include path and order by changing the proguardFiles
# directive in build.gradle.
#
# For more details, see
#   http://developer.android.com/guide/developing/tools/proguard.html

# Add any project specific keep options here:



# Keep all React Native classes
-keep class com.facebook.react.** { *; }

# Keep all methods annotated with @ReactMethod
-keepclassmembers class * {
    @com.facebook.react.bridge.ReactMethod <methods>;
}

# Keep all classes used by the React Native bridge
-keepclassmembers class * {
    @com.facebook.react.uimanager.annotations.ReactProp <methods>;
}

# Keep the main application class
-keep class com.bbhangra.MainApplication { *; }

# Keep the main activity class
-keep class com.bbhangra.MainActivity { *; }

# Keep all classes and methods that might be used by reflection
-keepclassmembers class * {
    @com.facebook.react.uimanager.annotations.ReactPropGroup <methods>;
}

# Keep classes for Firebase
-keep class com.google.firebase.** { *; }
-dontwarn com.google.firebase.**

# Keep classes for React Native push notification
-keep class com.dieam.reactnativepushnotification.** { *; }
-dontwarn com.dieam.reactnativepushnotification.**

# Keep Kotlin metadata for all classes
-keep class kotlin.Metadata { *; }
-dontwarn kotlin.**

# Keep annotations
-keepattributes *Annotation*

# Keep the annotation processor classes
-keep class javax.annotation.** { *; }
-dontwarn javax.annotation.**

# Keep the main entry points of the app
-keep public class * extends android.app.Application { *; }
-keep public class * extends android.app.Activity { *; }
-keep public class * extends android.app.Service { *; }
-keep public class * extends android.content.BroadcastReceiver { *; }
-keep public class * extends android.content.ContentProvider { *; }

# Keep custom views
-keep public class * extends android.view.View { *; }

# Keep classes used in XML layouts
-keepclassmembers class * {
    public <init>(android.content.Context, android.util.AttributeSet);
    public <init>(android.content.Context, android.util.AttributeSet, int);
}
