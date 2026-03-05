<?php
/**
 * Test File for Get Courses API with Chapters
 * Tests the updated get_courses.php API that now includes chapter information
 */

// Configuration
$config = [
    'api_token' => '3ddb51e2e389e6da73df2e9157e73d42', // Replace with your actual token
    'base_url' => 'https://weult.com/Scratch_Eschoo',
    'endpoint' => '/tv_login/api/get_courses.php'
];

// Headers for output
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Get Courses API with Chapters - Scratch E-School</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.2em;
            opacity: 0.9;
        }

        .config-section {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
        }

        .config-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .config-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        .config-item strong {
            color: #495057;
            display: block;
            margin-bottom: 5px;
        }

        .config-item span {
            color: #28a745;
            font-family: monospace;
            font-size: 0.9em;
        }

        .filters-section {
            background: #e9ecef;
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .filter-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        .filter-item label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }

        .filter-item select, .filter-item input {
            width: 100%;
            padding: 8px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            font-size: 0.9em;
        }

        .test-section {
            padding: 30px;
        }

        .test-button {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: all 0.2s;
            margin-bottom: 20px;
        }

        .test-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(40,167,69,0.3);
        }

        .url-display {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-family: monospace;
            font-size: 0.9em;
            word-break: break-all;
        }

        .response-area {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }

        .response-area h3 {
            color: #495057;
            margin-bottom: 15px;
            border-bottom: 2px solid #28a745;
            padding-bottom: 10px;
        }

        .response-content {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            font-family: monospace;
            font-size: 0.85em;
            white-space: pre-wrap;
            max-height: 400px;
            overflow-y: auto;
        }

        .loading {
            display: none;
            text-align: center;
            color: #6c757d;
            font-style: italic;
            margin: 20px 0;
        }

        .success {
            color: #28a745;
        }

        .error {
            color: #dc3545;
        }

        .info {
            color: #17a2b8;
        }

        .footer {
            background: #343a40;
            color: white;
            text-align: center;
            padding: 20px;
            font-size: 0.9em;
        }

        @media (max-width: 768px) {
            .config-grid, .filters-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧪 Test Get Courses API with Chapters</h1>
            <p>اختبار واجهة جلب الدورات مع معلومات الفصول - Scratch E-School</p>
        </div>

        <div class="config-section">
            <div class="config-grid">
                <div class="config-item">
                    <strong>🔑 API Token:</strong>
                    <span><?php echo $config['api_token']; ?></span>
                </div>
                <div class="config-item">
                    <strong>🌐 Base URL:</strong>
                    <span><?php echo $config['base_url']; ?></span>
                </div>
                <div class="config-item">
                    <strong>📡 Endpoint:</strong>
                    <span><?php echo $config['endpoint']; ?></span>
                </div>
            </div>
        </div>

        <div class="filters-section">
            <h3 style="margin-bottom: 20px; color: #495057;">🔍 فلاتر اختيارية</h3>
            <div class="filters-grid">
                <div class="filter-item">
                    <label for="subject_id">المادة:</label>
                    <select id="subject_id">
                        <option value="">جميع المواد</option>
                        <option value="1">الرياضيات</option>
                        <option value="2">العلوم</option>
                        <option value="3">اللغة العربية</option>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="class_id">الصف:</label>
                    <select id="class_id">
                        <option value="">جميع الصفوف</option>
                        <option value="1">الصف السابع</option>
                        <option value="2">الصف الثامن</option>
                        <option value="3">الصف التاسع</option>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="chapter_id">الفصل:</label>
                    <select id="chapter_id">
                        <option value="">جميع الفصول</option>
                        <option value="1">الفصل الأول</option>
                        <option value="2">الفصل الثاني</option>
                        <option value="3">الفصل الثالث</option>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="content_type">نوع المحتوى:</label>
                    <select id="content_type">
                        <option value="">جميع الأنواع</option>
                        <option value="lesson">درس</option>
                        <option value="exercises">تمارين</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="test-section">
            <button class="test-button" onclick="testGetCourses()">
                🧪 اختبار Get Courses API
            </button>

            <div class="loading" id="loading">جاري الاختبار...</div>

            <div class="url-display" id="url-display">
                <strong>URL:</strong> <?php echo $config['base_url'] . $config['endpoint']; ?>?token=<?php echo $config['api_token']; ?>
            </div>

            <div class="response-area">
                <h3>📤 الاستجابة:</h3>
                <div class="response-content" id="response-content">اضغط على زر الاختبار لبدء الاختبار</div>
            </div>
        </div>

        <div class="footer">
            <p>🧪 Test Get Courses API with Chapters - Scratch E-School System</p>
            <p>تم تحديث الواجهة لتشمل معلومات الفصول (Chapters)</p>
        </div>
    </div>

    <script>
        async function testGetCourses() {
            const button = event.target;
            const loading = document.getElementById('loading');
            const response = document.getElementById('response-content');
            const urlDisplay = document.getElementById('url-display');
            
            button.disabled = true;
            loading.style.display = 'block';
            response.textContent = 'جاري الاختبار...';
            
            try {
                // Get filter values
                const subjectId = document.getElementById('subject_id').value;
                const classId = document.getElementById('class_id').value;
                const chapterId = document.getElementById('chapter_id').value;
                const contentType = document.getElementById('content_type').value;
                
                // Build URL with filters
                let url = '<?php echo $config['base_url'] . $config['endpoint']; ?>?token=<?php echo $config['api_token']; ?>';
                
                if (subjectId) url += `&subject_id=${subjectId}`;
                if (classId) url += `&class_id=${classId}`;
                if (chapterId) url += `&chapter_id=${chapterId}`;
                if (contentType) url += `&content_type=${contentType}`;
                
                // Update URL display
                urlDisplay.innerHTML = `<strong>URL:</strong> ${url}`;
                
                const response_data = await fetch(url);
                const data = await response_data.json();
                
                if (data.success) {
                    response.innerHTML = `<span class="success">✅ نجح الاختبار!</span>\n\n<strong>Status:</strong> ${response_data.status}\n<strong>Response:</strong>\n${JSON.stringify(data, null, 2)}`;
                } else {
                    response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${data.message}`;
                }
            } catch (error) {
                response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${error.message}`;
            } finally {
                button.disabled = false;
                loading.style.display = 'none';
            }
        }

        // Update URL display when filters change
        document.getElementById('subject_id').addEventListener('change', updateUrlDisplay);
        document.getElementById('class_id').addEventListener('change', updateUrlDisplay);
        document.getElementById('chapter_id').addEventListener('change', updateUrlDisplay);
        document.getElementById('content_type').addEventListener('change', updateUrlDisplay);

        function updateUrlDisplay() {
            const subjectId = document.getElementById('subject_id').value;
            const classId = document.getElementById('class_id').value;
            const chapterId = document.getElementById('chapter_id').value;
            const contentType = document.getElementById('content_type').value;
            
            let url = '<?php echo $config['base_url'] . $config['endpoint']; ?>?token=<?php echo $config['api_token']; ?>';
            
            if (subjectId) url += `&subject_id=${subjectId}`;
            if (classId) url += `&class_id=${classId}`;
            if (chapterId) url += `&chapter_id=${chapterId}`;
            if (contentType) url += `&content_type=${contentType}`;
            
            document.getElementById('url-display').innerHTML = `<strong>URL:</strong> ${url}`;
        }
    </script>
</body>
</html>
