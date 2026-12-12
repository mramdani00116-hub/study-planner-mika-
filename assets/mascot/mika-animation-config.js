/* Mika animation profile: cute style, active idle, smooth pointer tracking.
   Keep the model's own .moc3 rig and physics3.json unchanged. */
window.MIKA_ANIMATION_CONFIG = Object.freeze({
  profile: "cute-active-smooth",
  breath: Object.freeze({
    centerRatio: 0.50,
    amplitudeRatio: 0.055,
    cyclesPerSecond: 0.16
  }),
  focus: Object.freeze({
    smoothingMs: 210,
    idleXRatio: 0.020,
    idleYRatio: 0.012,
    idleSecondaryXRatio: 0.008,
    idleSecondaryYRatio: 0.006,
    idleCyclesPerSecondX: 0.085,
    idleCyclesPerSecondY: 0.11,
    pointerIdleBlend: 0.22
  }),
  quality: "auto"
});
