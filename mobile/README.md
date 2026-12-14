# TraceFlow Android — actual build and execution
Flutter 3.50.3 / Dart 3.14.3; locked dependencies; Android arm64 debug build for API24+.
Five widget/client tests pass and the analyzer reports no issues. One native Android 16/API36 integration test on the DNY_NX9 phone passed with zero failed/skipped tests: manager login, TF-1042 held/quarantine lookup, named receipt posting, new-batch lookup and Quality subsystem case lookup. This is automated physical-device evidence, not a human manual test/video. Camera scanning was not exercised.
The final APK is the normal lib/main.dart entrypoint, rebuilt after instrumentation and signature/hash-checked. Debug-only local HTTP is enabled for the classroom; release defaults are not weakened. App data backup is disabled, and the debug foreground window stays awake during tests/demo.

On the original workstation, run both APIs, connect/authorize USB debugging, install the APK, then:
    adb reverse tcp:8000 tcp:8000
    adb reverse tcp:8001 tcp:8001
The packaged build uses http://127.0.0.1:8000 and :8001 through those USB forwards. It is a debug demonstration artifact, not a Play Store release or standalone cloud service.
To rebuild, set PUB_CACHE/GRADLE_USER_HOME/ANDROID_HOME/JAVA_HOME appropriately and run flutter pub get, flutter analyze, flutter test, then flutter build apk --debug --target-platform android-arm64 -t lib/main.dart with the two URL dart-defines. Do not distribute an APK built with integration_test/app_test.dart as its target.
The native instrumentation target is android/app/src/androidTest/.../MainActivityTest.kt. Test dependencies are aligned in debug/instrumentation configurations; production stock logic remains on the server. Exact logs, JUnit XML, limitations and hashes accompany the APK.

## Final replacement installation
The normal lib/main.dart APK was rebuilt, its ZIP and Android signature verified. Replacing the native-test build on the phone was blocked by Android insufficient internal storage. Free additional internal storage, then install the supplied normal APK. The earlier native physical workflow PASS remains valid; the final normal APK replacement is not claimed installed. No unrelated phone data was removed.
