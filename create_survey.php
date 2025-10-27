<?php
// create_survey.php
require_once __DIR__ . '/functions.php';
require_login();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $questions_json = $_POST['questions_json'] ?? '[]';
        $questions = json_decode($questions_json, true);
        if ($title === '' || !is_array($questions) || count($questions) === 0) {
            $err = 'Provide a title and at least one question.';
        } else {
            // create survey
            $slug = make_slug($title);
            $db->beginTransaction();
            try {
                $stmt = $db->prepare('INSERT INTO surveys (user_id, title, slug, description) VALUES (?, ?, ?, ?)');
                $stmt->execute([current_user_id(), $title, $slug, $description]);
                $survey_id = (int)$db->lastInsertId();
                $qstmt = $db->prepare('INSERT INTO questions (survey_id, `type`, question_text, meta, sort_order) VALUES (?, ?, ?, ?, ?)');
                foreach ($questions as $i => $q) {
                    $meta = isset($q['meta']) ? json_encode($q['meta'], JSON_UNESCAPED_UNICODE) : null;
                    $qstmt->execute([$survey_id, $q['type'], $q['text'], $meta, $i]);
                }
                $db->commit();
                header('Location: dashboard.php');
                exit;
            } catch (Exception $e) {
                $db->rollBack();
                $err = 'Could not create survey.';
            }
        }
    }
}
$token = csrf_token();
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="styles.css">
<title>Create Survey</title>
</head><body class="bg-slate-50 min-h-screen">
  <div class="max-w-3xl mx-auto p-6">
    <div class="bg-white p-6 rounded shadow">
      <h1 class="text-xl font-semibold mb-3">Create Survey</h1>
      <?php if ($err): ?><div class="p-2 bg-red-100 text-red-700 mb-3 rounded"><?php echo e($err) ?></div><?php endif; ?>
      <form id="surveyForm" method="post" novalidate>
        <input type="hidden" name="csrf" value="<?php echo e($token) ?>">
        <label class="block mb-2">Title <input name="title" class="w-full mt-1 rounded border p-2" required></label>
        <label class="block mb-4">Description <textarea name="description" class="w-full mt-1 rounded border p-2 h-20"></textarea></label>

        <h2 class="text-lg font-semibold mb-3">Questions</h2>
        <div id="questions" class="space-y-4 mb-4"></div>

        <!-- Add Question Form -->
        <div id="addQuestionForm" class="border-2 border-dashed border-gray-300 rounded-lg p-4 bg-gray-50 hidden">
          <h3 class="font-medium mb-3">Add New Question</h3>
          
          <label class="block mb-3">
            Question Type
            <select id="qType" class="w-full mt-1 rounded border p-2">
              <option value="short">Short text</option>
              <option value="long">Long text</option>
              <option value="single">Single choice (radio)</option>
              <option value="multi">Multiple choice (checkbox)</option>
              <option value="rating">Rating 1-5</option>
            </select>
          </label>

          <label class="block mb-3">
            Question Text
            <textarea id="qText" class="w-full mt-1 rounded border p-2 h-20" placeholder="Enter your question here..." required></textarea>
          </label>

          <div id="optionsContainer" class="mb-3 hidden">
            <label class="block mb-2">Options</label>
            <div id="optionsList" class="space-y-2 mb-2"></div>
            <button type="button" id="addOption" class="px-3 py-1 text-sm bg-gray-200 hover:bg-gray-300 rounded">+ Add Option</button>
          </div>

          <div class="flex gap-2">
            <button type="button" id="saveQuestion" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded">Save Question</button>
            <button type="button" id="cancelQuestion" class="px-4 py-2 border hover:bg-gray-100 rounded">Cancel</button>
          </div>
        </div>

        <button type="button" id="showAddForm" class="w-full px-4 py-3 border-2 border-dashed border-gray-300 hover:border-green-600 hover:bg-green-50 rounded-lg text-gray-600 hover:text-green-600 font-medium transition">
          + Add Question
        </button>

        <input type="hidden" name="questions_json" id="questions_json">
        <div class="mt-6 flex gap-2">
          <button class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded">Create Survey</button>
          <a class="px-4 py-2 border hover:bg-gray-100 rounded" href="dashboard.php">Cancel</a>
        </div>
      </form>
    </div>
  </div>

<script>
(function(){
  const questions = [];
  const qContainer = document.getElementById('questions');
  const qJson = document.getElementById('questions_json');
  const addForm = document.getElementById('addQuestionForm');
  const showAddBtn = document.getElementById('showAddForm');
  const qTypeSelect = document.getElementById('qType');
  const optionsContainer = document.getElementById('optionsContainer');
  const optionsList = document.getElementById('optionsList');

  // Show/hide options based on question type
  qTypeSelect.addEventListener('change', () => {
    const type = qTypeSelect.value;
    if (type === 'single' || type === 'multi') {
      optionsContainer.classList.remove('hidden');
      if (optionsList.children.length === 0) {
        addOptionField('');
        addOptionField('');
      }
    } else {
      optionsContainer.classList.add('hidden');
    }
  });

  function addOptionField(value = '') {
    const div = document.createElement('div');
    div.className = 'flex gap-2';
    div.innerHTML = `
      <input type="text" class="option-input flex-1 rounded border p-2" placeholder="Option text" value="${value}">
      <button type="button" class="remove-option px-3 py-2 border hover:bg-red-50 text-red-600 rounded">×</button>
    `;
    div.querySelector('.remove-option').onclick = () => {
      if (optionsList.children.length > 1) {
        div.remove();
      } else {
        alert('At least one option is required');
      }
    };
    optionsList.appendChild(div);
  }

  document.getElementById('addOption').addEventListener('click', () => {
    addOptionField('');
  });

  showAddBtn.addEventListener('click', () => {
    addForm.classList.remove('hidden');
    showAddBtn.classList.add('hidden');
    document.getElementById('qText').focus();
  });

  document.getElementById('cancelQuestion').addEventListener('click', () => {
    resetAddForm();
  });

  document.getElementById('saveQuestion').addEventListener('click', () => {
    const type = qTypeSelect.value;
    const text = document.getElementById('qText').value.trim();
    
    if (!text) {
      alert('Please enter a question text');
      return;
    }

    const q = { type: type, text: text, meta: {} };

    if (type === 'single' || type === 'multi') {
      const options = Array.from(document.querySelectorAll('.option-input'))
        .map(inp => inp.value.trim())
        .filter(Boolean);
      
      if (options.length === 0) {
        alert('Please add at least one option');
        return;
      }
      q.meta.options = options;
    }

    questions.push(q);
    render();
    resetAddForm();
  });

  function resetAddForm() {
    addForm.classList.add('hidden');
    showAddBtn.classList.remove('hidden');
    document.getElementById('qText').value = '';
    optionsList.innerHTML = '';
    optionsContainer.classList.add('hidden');
    qTypeSelect.value = 'short';
  }

  function render() {
    qContainer.innerHTML = '';
    questions.forEach((q, idx) => {
      const div = document.createElement('div');
      div.className = 'p-4 border rounded bg-white hover:shadow-md transition';
      
      let html = `
        <div class="flex justify-between items-start gap-4">
          <div class="flex-1">
            <div class="flex items-center gap-2 mb-2">
              <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded font-medium">Q${idx+1}</span>
              <span class="px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded">${formatType(q.type)}</span>
            </div>
            <div class="text-gray-900 font-medium">${escapeHtml(q.text)}</div>
      `;
      
      if (q.type === 'single' || q.type === 'multi') {
        html += `<div class="mt-2 text-sm text-gray-600">Options: ${q.meta.options.map(escapeHtml).join(', ')}</div>`;
      }
      
      html += `
          </div>
          <div class="flex gap-1">
            <button data-idx="${idx}" class="up px-2 py-1 border hover:bg-gray-100 rounded" title="Move up">↑</button>
            <button data-idx="${idx}" class="down px-2 py-1 border hover:bg-gray-100 rounded" title="Move down">↓</button>
            <button data-idx="${idx}" class="del px-2 py-1 border hover:bg-red-50 text-red-600 rounded" title="Delete">×</button>
          </div>
        </div>
      `;
      
      div.innerHTML = html;
      qContainer.appendChild(div);
    });
    qJson.value = JSON.stringify(questions);
    attachHandlers();
  }

  function formatType(type) {
    const types = {
      'short': 'Short Text',
      'long': 'Long Text',
      'single': 'Single Choice',
      'multi': 'Multiple Choice',
      'rating': 'Rating'
    };
    return types[type] || type;
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  function attachHandlers(){
    qContainer.querySelectorAll('.up').forEach(btn=>{
      btn.onclick = ()=> {
        const i = Number(btn.dataset.idx);
        if (i > 0) { 
          const t = questions[i-1]; 
          questions[i-1] = questions[i]; 
          questions[i] = t; 
          render(); 
        }
      };
    });
    qContainer.querySelectorAll('.down').forEach(btn=>{
      btn.onclick = ()=> {
        const i = Number(btn.dataset.idx);
        if (i < questions.length - 1) { 
          const t = questions[i+1]; 
          questions[i+1] = questions[i]; 
          questions[i] = t; 
          render(); 
        }
      };
    });
    qContainer.querySelectorAll('.del').forEach(btn=>{
      btn.onclick = ()=> { 
        if (confirm('Delete this question?')) {
          questions.splice(Number(btn.dataset.idx), 1); 
          render(); 
        }
      };
    });
  }

  // Initialize
  render();

  document.getElementById('surveyForm').addEventListener('submit', (e)=>{
    if (questions.length === 0) {
      e.preventDefault();
      alert('Add at least one question.');
      return;
    }
  });

})();
</script>
</body></html>