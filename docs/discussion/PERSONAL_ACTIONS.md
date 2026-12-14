# What the team must do personally
1. Arsany + one tester/narrator: execute the manual session in docs/testing/manual/START_HERE.md. Start with Group A only. Record actual screen actions, microphone narration, results and timestamps in observations.csv. All24 steps currently NOT RUN.
2. Reem/Mina or designated facilitators: recruit five representative operators and run the exact NFR-06 sheet in docs/testing/usability/RUN_STUDY.md. Return the actual CSV; participation alone is not acceptance.
3. Phone owner: free additional INTERNAL storage using your own chosen personal files/apps; no unrelated data is removed by project tools. Reconnect/unlock/authorize USB. The normal APK is mobile/build/app/outputs/flutter-apk/app-debug.apk. Install with the project's adb, forward8000/8001 and open TraceFlow. Use the prepared TF1042-QR card for actual camera recognition; retain any failure.
4. Design/print owner: import the approved V6.1 native file and60x100cm print PDF; use POSTER_FINAL_CONTENT.md for final statistics/authentic screenshots. Obtain printer proof/profile/bleed instructions; approve and physically print. No approved V6.1 file was found locally.
5. Arsany: obtain real GitHub usernames and Jira account emails for the six teammates and TA. Grant only appropriate private access; do not make coursework public. Confirm group number and the rubric's20-versus-listed18 mark discrepancy with TA.
6. All seven: rehearse FINAL_DISCUSSION_GUIDE.md and individually explain the system and source. Intended review allocations are not fabricated past contributions.
After actual observations/video/usability/poster files arrive, the report/results/acceptance matrix and both final ZIPs are rebuilt together. The old ZIPs are superseded and must not be submitted unchanged.

## Android commands from the D: project root, after USB authorization and freeing internal storage
    .\.runtime\android-sdk\platform-tools\adb.exe devices
    .\.runtime\android-sdk\platform-tools\adb.exe install -r .\mobile\build\app\outputs\flutter-apk\app-debug.apk
    .\.runtime\android-sdk\platform-tools\adb.exe reverse tcp:8000 tcp:8000
    .\.runtime\android-sdk\platform-tools\adb.exe reverse tcp:8001 tcp:8001
    .\.runtime\android-sdk\platform-tools\adb.exe shell am start -n edu.ecu.traceflow.traceflow_mobile/.MainActivity
If installation fails, retain the exact error and do not mark the normal APK installed. Both backends must run. Do not delete unrelated phone data.
