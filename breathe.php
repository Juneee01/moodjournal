<?php
require_once __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/header.php';
?>
<h1>Calm Space</h1>
<p class="muted">Take a moment to slow down. Choose an exercise below.</p>

<div class="card">
  <div class="exercise-tabs">
    <button type="button" class="tab-btn active" id="tab-breathe" onclick="showExercise('breathe')">4-4-4 Breathing</button>
    <button type="button" class="tab-btn" id="tab-ground" onclick="showExercise('ground')">5-4-3-2-1 Grounding</button>
  </div>

  <!-- Breathing -->
  <div id="exercise-breathe">
    <div class="breathe-wrap">
      <div id="circle" class="breathe-circle"></div>
      <p id="breathe-label" class="breathe-label">Ready</p>
    </div>
    <button type="button" id="startBtn" onclick="startBreathing()">Start 4-4-4</button>
    <p class="muted" style="text-align:center;margin-top:10px;">Inhale 4s · Hold 4s · Exhale 4s · 4 rounds</p>
  </div>

  <!-- Grounding -->
  <div id="exercise-ground" style="display:none;">
    <div class="ground-steps">
      <div class="ground-step" onclick="toggleGround(this)">
        <span class="ground-num">5</span>
        <div><strong>Things you can see</strong><p class="muted">Look around and name five.</p></div>
      </div>
      <div class="ground-step" onclick="toggleGround(this)">
        <span class="ground-num">4</span>
        <div><strong>Things you can touch</strong><p class="muted">Notice textures around you.</p></div>
      </div>
      <div class="ground-step" onclick="toggleGround(this)">
        <span class="ground-num">3</span>
        <div><strong>Things you can hear</strong><p class="muted">Listen for distant sounds.</p></div>
      </div>
      <div class="ground-step" onclick="toggleGround(this)">
        <span class="ground-num">2</span>
        <div><strong>Things you can smell</strong><p class="muted">Take a slow breath in.</p></div>
      </div>
      <div class="ground-step" onclick="toggleGround(this)">
        <span class="ground-num">1</span>
        <div><strong>Thing you can taste</strong><p class="muted">Take a sip of water.</p></div>
      </div>
    </div>
    <p class="muted" style="text-align:center;margin-top:8px;">Tap each step as you finish it.</p>
  </div>
</div>

<script>
let breathing = false;
let timerId = null;
function setLabel(txt) { document.getElementById('breathe-label').textContent = txt; }
function startBreathing() {
  if (breathing) { stopBreathing(); return; }
  breathing = true;
  document.getElementById('startBtn').textContent = 'Stop';
  const circle = document.getElementById('circle');
  const cycle = [
    { label: 'Inhale', cls: 'grow', dur: 4000 },
    { label: 'Hold',   cls: 'hold', dur: 4000 },
    { label: 'Exhale', cls: 'shrink', dur: 4000 }
  ];
  let round = 0;
  function runPhase(index) {
    if (!breathing) return;
    const phase = cycle[index];
    setLabel(phase.label);
    circle.className = 'breathe-circle ' + phase.cls;
    timerId = setTimeout(() => {
      if (!breathing) return;
      if (index + 1 < cycle.length) runPhase(index + 1);
      else {
        round++;
        if (round < 4) runPhase(0);
        else { stopBreathing(); setLabel('Done. Notice how you feel.'); }
      }
    }, phase.dur);
  }
  runPhase(0);
}
function stopBreathing() {
  breathing = false;
  clearTimeout(timerId);
  document.getElementById('startBtn').textContent = 'Start 4-4-4';
  document.getElementById('circle').className = 'breathe-circle';
  if (!document.getElementById('breathe-label').textContent.startsWith('Done')) setLabel('Ready');
}
function showExercise(which) {
  document.getElementById('exercise-breathe').style.display = which === 'breathe' ? 'block' : 'none';
  document.getElementById('exercise-ground').style.display = which === 'ground' ? 'block' : 'none';
  document.getElementById('tab-breathe').classList.toggle('active', which === 'breathe');
  document.getElementById('tab-ground').classList.toggle('active', which === 'ground');
  if (which !== 'breathe' && breathing) stopBreathing();
}
function toggleGround(el) {
  el.classList.toggle('done');
}
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>