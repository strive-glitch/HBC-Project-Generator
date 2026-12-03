<?php
declare(strict_types=1);
session_start();

$dataDir = __DIR__ . '/data';
$dataFile = $dataDir . '/projects.json';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([], JSON_PRETTY_PRINT));
}

function readProjects(string $file): array {
    $raw = @file_get_contents($file);
    $items = json_decode($raw ?: '[]', true);
    return is_array($items) ? $items : [];
}
function sendJson(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['api'] ?? '') === 'list') {
    sendJson(['projects' => readProjects($dataFile)]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['api'] ?? '') === 'save') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input) || empty($input['title']) || empty($input['topic'])) {
        sendJson(['error' => 'Project title and topic are required.'], 400);
    }
    $projects = readProjects($dataFile);
    $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['id'] ?? ''));
    if ($id === '') {
        $id = bin2hex(random_bytes(6));
    }
    $project = [
        'id' => $id,
        'title' => mb_substr(trim((string)$input['title']), 0, 140),
        'topic' => mb_substr(trim((string)$input['topic']), 0, 200),
        'subject' => mb_substr(trim((string)($input['subject'] ?? '')), 0, 80),
        'community' => mb_substr(trim((string)($input['community'] ?? '')), 0, 160),
        'updatedAt' => date('c'),
        'stages' => is_array($input['stages'] ?? null) ? $input['stages'] : []
    ];
    $found = false;
    foreach ($projects as $i => $old) {
        if (($old['id'] ?? '') === $id) {
            $projects[$i] = $project;
            $found = true;
            break;
        }
    }
    if (!$found) array_unshift($projects, $project);
    if (file_put_contents($dataFile, json_encode($projects, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
        sendJson(['error' => 'Could not save. Check that the data folder is writable.'], 500);
    }
    sendJson(['ok' => true, 'project' => $project]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['api'] ?? '') === 'delete') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (string)($input['id'] ?? '');
    $projects = array_values(array_filter(readProjects($dataFile), fn($p) => ($p['id'] ?? '') !== $id));
    file_put_contents($dataFile, json_encode($projects, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    sendJson(['ok' => true]);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>HBC Project Generator</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="#"><span class="brand-mark">H</span><span>HBC <b>Project Generator</b><small>Zimbabwe • Heritage-Based Curriculum</small></span></a>
  <span class="top-tag">STUDENT WORKSPACE</span>
</header>
<div class="app-shell">
  <aside class="sidebar">
    <div class="side-label">WORKSPACE</div>
    <button class="nav-item active" id="navCreate">＋ <span>Create project</span></button>
    <button class="nav-item" id="navProjects">▤ <span>My projects</span></button>
    <div class="side-note"><b>Learning reminder</b><p>Use generated text as a starting draft. Check your teacher's instructions and carry out real investigations in your community.</p></div>
    <div class="side-footer">HBC GENERATOR <span>v1.0</span></div>
  </aside>

  <main class="main">
    <section id="createView">
      <div class="page-heading">
        <div><p class="eyebrow">PROJECT WORKSPACE</p><h1>Create an HBC project</h1><p class="muted">Enter your topic and build a structured six-stage project draft.</p></div>
        <span class="status-pill"><i></i> Ready to create</span>
      </div>
      <div class="layout-grid">
        <section class="panel form-panel">
          <div class="panel-heading"><div class="number-icon">01</div><div><h2>Project details</h2><p>Tell us what your project is about.</p></div></div>
          <form id="projectForm">
            <label for="projectTitle">Project title</label>
            <input id="projectTitle" maxlength="140" placeholder="e.g. Smart school attendance register" required>
            <div class="two-col">
              <div><label for="subject">Subject / learning area</label>
                <select id="subject">
                  <option>Computer Science</option><option>Agriculture</option><option>Biology</option>
                  <option>Geography</option><option>Heritage Studies</option><option>Physics</option>
                  <option>Chemistry</option><option>Mathematics</option><option>Food Technology</option>
                  <option>Design and Technology</option><option>Other</option>
                </select>
              </div>
              <div><label for="community">Community / school</label><input id="community" placeholder="e.g. Kotwa, Zimbabwe"></div>
            </div>
            <label for="topic">Project topic or problem</label>
            <textarea id="topic" rows="4" maxlength="200" placeholder="Describe the problem you want to solve..." required></textarea>
            <div class="hint">Tip: Be specific. Mention who experiences the problem and where it happens.</div>
            <div class="button-row"><button class="btn btn-primary" type="submit">✦ Generate project draft</button><button class="btn btn-light" type="reset">Clear</button></div>
          </form>
          <div class="notice"><b>About this generator</b><p>This first version creates an editable project framework from your details. It does not yet connect to an AI service, so review and personalise every section with your own findings.</p></div>
        </section>
        <section class="panel guide-panel">
          <p class="eyebrow">PROJECT FRAMEWORK</p><h2>Six project stages</h2><p class="muted small">Your draft is organised into these sections.</p>
          <div class="stage-list">
            <div><span>1</span><section><b>Problem identification</b><small>Problem, effects, people affected and statement of intent.</small></section></div>
            <div><span>2</span><section><b>Investigation</b><small>Explore three existing ideas and what you learn from them.</small></section></div>
            <div><span>3</span><section><b>Generation of ideas</b><small>Develop three possible solutions and compare them.</small></section></div>
            <div><span>4</span><section><b>Development</b><small>Choose and explain the solution, materials and process.</small></section></div>
            <div><span>5</span><section><b>Presentation</b><small>Describe the final product, service or solution.</small></section></div>
            <div><span>6</span><section><b>Evaluation</b><small>Test the solution, identify limitations and recommend improvements.</small></section></div>
          </div>
        </section>
      </div>
    </section>

    <section id="editorView" class="hidden">
      <div class="page-heading">
        <div><p class="eyebrow">PROJECT EDITOR</p><h1 id="editorTitle">Your project</h1><p class="muted" id="editorSubtitle"></p></div>
        <div class="button-row"><button class="btn btn-light" id="backButton">← Back</button><button class="btn btn-light" id="printButton">⇩ Export / Print PDF</button><button class="btn btn-primary" id="saveButton">Save project</button></div>
      </div>
      <div class="editor-layout">
        <nav class="stage-nav" id="stageNav"></nav>
        <article class="panel editor-panel">
          <div class="editor-toolbar"><span class="eyebrow" id="stageCounter">STAGE 1 OF 6</span><span class="editable-label">EDITABLE DRAFT</span></div>
          <h2 id="stageHeading"></h2>
          <p class="muted" id="stageDescription"></p>
          <label for="stageContent">Project content</label>
          <textarea id="stageContent" class="stage-textarea"></textarea>
          <div class="editor-bottom"><span class="hint">Edit this draft using your own research and evidence.</span><button class="btn btn-primary" id="nextStage">Next stage →</button></div>
        </article>
      </div>
    </section>

    <section id="projectsView" class="hidden">
      <div class="page-heading"><div><p class="eyebrow">YOUR WORK</p><h1>My projects</h1><p class="muted">Open a saved project and continue editing.</p></div><button class="btn btn-primary" id="newProjectButton">＋ New project</button></div>
      <div id="projectList" class="project-list"></div>
    </section>
    <footer>HBC Project Generator <span>•</span> A learning support tool for Zimbabwean students</footer>
  </main>
</div>
<div id="toast" class="toast" role="status"></div>
<script src="app.js"></script>
</body>
</html>
