# Keep runtime metadata used by Retrofit/Gson while allowing the app's own
# implementation to be optimised and obfuscated in release builds.
-keepattributes Signature,*Annotation*,EnclosingMethod,InnerClasses

# Jitsi and React Native resolve SDK classes dynamically.
-keep class org.jitsi.meet.sdk.** { *; }
-keep class com.facebook.react.** { *; }
-keep class com.facebook.soloader.** { *; }

# Firebase manifest/SDK entry points are loaded at runtime.
-keep class com.google.firebase.** { *; }
-keep class com.onesignal.** { *; }

# Retrofit service methods and Gson model fields must retain generic metadata.
-keep,allowobfuscation,allowoptimization interface * { @retrofit2.http.* <methods>; }
-keepclassmembers,allowobfuscation class * {
    @com.google.gson.annotations.SerializedName <fields>;
}

# The production build uses R8. Most legacy API models rely on their Java field
# names instead of @SerializedName, so obfuscating those fields makes Gson return
# empty student/batch records even when the server response is valid.
-keep class com.nexedu.classes.model.** { *; }

# Keep useful source information in Firebase Crashlytics reports.
-keepattributes SourceFile,LineNumberTable

-dontwarn org.osgi.annotation.bundle.Export
# You can control the set of applied configuration files using the
# proguardFiles setting in build.gradle.
#
# For more details, see
#   http://developer.android.com/guide/developing/tools/proguard.html

# If your project uses WebView with JS, uncomment the following
# and specify the fully qualified class name to the JavaScript interface
# class:
#-keepclassmembers class fqcn.of.javascript.interface.for.webview {
#   public *;
#}

# Uncomment this to preserve the line number information for
# debugging stack traces.
#-keepattributes SourceFile,LineNumberTable

# If you keep the line number information, uncomment this to
# hide the original source file name.
#-renamesourcefileattribute SourceFile
