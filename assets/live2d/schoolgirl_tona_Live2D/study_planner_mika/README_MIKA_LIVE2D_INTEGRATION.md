# Study Planner — Mika Live2D Integration

## Status
The uploaded tona model package was inspected and a web integration patch has been prepared. The project code now attempts to load the model as a floating Live2D character, while retaining the previous sprite fallback if the model or runtime cannot load.

## Model package findings
- Cubism model settings, `.moc3`, 4096×4096 texture, physics and 11 expression files are present.
- No `.motion3.json` motion files are included.
- The web model settings patch registers the existing expressions and enables the model's eye-blink and lip-sync parameter groups.
- Idle body/head movement is generated with JavaScript parameter animation. Physics is referenced by the model settings.

## Install
1. Extract the original `schoolgirl_tona_Live2D.zip` into `assets/live2d/`. The resulting folder must be `assets/live2d/schoolgirl_tona_Live2D/`.
2. Keep `schoolgirl_tona.web.model3.json` in that folder (included in this project patch).
3. Optional: use `Mika_Tona_Lavender_Color_Patch.zip` to replace `schoolgirl_tona.4096/texture_00.png` with the lavender-hair/purple-iris recolor. Back up the original texture first.
4. Run Apache with XAMPP, log in, and open the Study Planner dashboard.
5. Keep an internet connection for the prototype runtime import from esm.sh and official Live2D Cubism Core URL.

## Runtime details
- Runtime wrapper: `live2d-web@0.9.0` (loaded as an ESM module).
- Cubism Core: official Live2D hosting URL for Cubism 5.3.
- For an offline or public production deployment, bundle the runtime and self-host Core after reviewing the applicable Live2D SDK license.

## Expression mapping
- neutral → clear expression
- happy → smile
- shy → cheek
- angry → angry
- sad → sad
- surprised → panic
- thinking → jitome
- heart → heart
- diamond → dia
- squint → kakkome
- white → shirome
- pale → aozameru

## Limitations
- The model package has no motion3 idle/talk animations.
- The idle movement is procedural and the mouth movement is timed to text; it is not audio-synchronized TTS lip sync.
- The model's recolored texture is an automatic first pass; inspect it in the rendered model. The model's body/outfit remains the original navy school uniform.
- The model should be credited: `illust & Live2D: tona（砂漠のスポイト）`.
- Do not redistribute or publicly mirror the original model files. The patch intentionally excludes the original `.moc3` and full source package.
