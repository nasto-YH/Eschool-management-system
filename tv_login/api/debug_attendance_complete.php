<?php
/**
 * Complete Debug File for Attendance APIs
 * Tests all attendance management APIs with real data
 * 
 * API Token: 74504d45ac5efd99ea9e38835ff3548e
 * Class ID: 2
 * Subject ID: 3
 */

// Configuration
$config = [
    'api_token' => '74504d45ac5efd99ea9e38835ff3548e',
    'class_id' => 2,
    'subject_id' => 3,
    'base_url' => 'https://weult.com/Scratch_Eschoo',
    'date' => date('Y-m-d') // Today's date
];

// Headers for output
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Debug Attendance APIs - Scratch E-School</title>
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
            max-width: 1400px;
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

        .api-section {
            padding: 30px;
        }

        .api-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
        }

        .api-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .api-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        .api-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .api-header h3 {
            font-size: 1.3em;
            margin-bottom: 5px;
        }

        .api-header p {
            opacity: 0.9;
            font-size: 0.9em;
        }

        .api-content {
            padding: 20px;
        }

        .debug-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }

        .debug-info h4 {
            color: #28a745;
            margin-bottom: 10px;
        }

        .debug-info p {
            margin: 5px 0;
            font-size: 0.9em;
        }

        .test-form {
            margin-bottom: 20px;
        }

        .test-button {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: all 0.2s;
            width: 100%;
        }

        .test-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,123,255,0.3);
        }

        .test-button:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        .response-area {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            min-height: 100px;
        }

        .response-area h4 {
            color: #495057;
            margin-bottom: 10px;
            font-size: 1em;
        }

        .response-content {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            font-family: monospace;
            font-size: 0.85em;
            white-space: pre-wrap;
            max-height: 300px;
            overflow-y: auto;
        }

        .loading {
            display: none;
            text-align: center;
            color: #6c757d;
            font-style: italic;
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

        .url-display {
            background: #e9ecef;
            padding: 10px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.85em;
            margin: 10px 0;
            word-break: break-all;
        }

        .json-example {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            font-family: monospace;
            font-size: 0.85em;
            margin: 10px 0;
            white-space: pre-wrap;
        }

        .footer {
            background: #343a40;
            color: white;
            text-align: center;
            padding: 20px;
            font-size: 0.9em;
        }

        @media (max-width: 768px) {
            .api-grid {
                grid-template-columns: 1fr;
            }
            
            .config-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧪 Debug Complete Attendance APIs</h1>
            <p>اختبار شامل لجميع واجهات الحضور والغياب - Scratch E-School</p>
        </div>

        <div class="config-section">
            <div class="config-grid">
                <div class="config-item">
                    <strong>🔑 API Token:</strong>
                    <span><?php echo $config['api_token']; ?></span>
                </div>
                <div class="config-item">
                    <strong>🏫 Class ID:</strong>
                    <span><?php echo $config['class_id']; ?></span>
                </div>
                <div class="config-item">
                    <strong>📚 Subject ID:</strong>
                    <span><?php echo $config['subject_id']; ?></span>
                </div>
                <div class="config-item">
                    <strong>📅 Date:</strong>
                    <span><?php echo $config['date']; ?></span>
                </div>
                <div class="config-item">
                    <strong>🌐 Base URL:</strong>
                    <span><?php echo $config['base_url']; ?></span>
                </div>
            </div>
        </div>

        <div class="api-section">
            <div class="api-grid">
                <!-- Get Class Students API -->
                <div class="api-card">
                    <div class="api-header">
                        <h3>👥 Get Class Students</h3>
                        <p>جلب قائمة الطلاب في الصف مع الجدول الزمني</p>
                    </div>
                    <div class="api-content">
                        <div class="debug-info">
                            <h4>🔍 معلومات الواجهة</h4>
                            <p><strong>Endpoint:</strong> GET /tv_login/api/get_class_students.php</p>
                            <p><strong>Parameters:</strong> token, class_id</p>
                            <p><strong>Purpose:</strong> جلب قائمة الطلاب مع معلومات الجدول الزمني</p>
                            <p><strong>Features:</strong> ✅ معلومات الوقت والقاعة</p>
                        </div>

                        <div class="url-display">
                            <strong>URL:</strong> <?php echo $config['base_url']; ?>/tv_login/api/get_class_students.php?token=<?php echo $config['api_token']; ?>&class_id=<?php echo $config['class_id']; ?>
                        </div>

                        <div class="test-form">
                            <button class="test-button" onclick="testGetClassStudents()">
                                🧪 اختبار Get Class Students
                            </button>
                        </div>

                        <div class="loading" id="loading-students">جاري الاختبار...</div>

                        <div class="response-area">
                            <h4>📤 الاستجابة:</h4>
                            <div class="response-content" id="response-students">اضغط على زر الاختبار لبدء الاختبار</div>
                        </div>
                    </div>
                </div>

                <!-- Get Today Attendance API -->
                <div class="api-card">
                    <div class="api-header">
                        <h3>📅 Get Today Attendance</h3>
                        <p>جلب جدول الحصص اليوم مع الأوقات</p>
                    </div>
                    <div class="api-content">
                        <div class="debug-info">
                            <h4>🔍 معلومات الواجهة</h4>
                            <p><strong>Endpoint:</strong> GET /tv_login/api/get_today_attendance.php</p>
                            <p><strong>Parameters:</strong> token</p>
                            <p><strong>Purpose:</strong> جلب جميع الحصص المجدولة اليوم</p>
                            <p><strong>Features:</strong> ✅ معلومات الوقت والقاعة</p>
                        </div>

                        <div class="url-display">
                            <strong>URL:</strong> <?php echo $config['base_url']; ?>/tv_login/api/get_today_attendance.php?token=<?php echo $config['api_token']; ?>
                        </div>

                        <div class="test-form">
                            <button class="test-button" onclick="testGetTodayAttendance()">
                                🧪 اختبار Get Today Attendance
                            </button>
                        </div>

                        <div class="loading" id="loading-today">جاري الاختبار...</div>

                        <div class="response-area">
                            <h4>📤 الاستجابة:</h4>
                            <div class="response-content" id="response-today">اضغط على زر الاختبار لبدء الاختبار</div>
                        </div>
                    </div>
                </div>

                <!-- Get Attendance History API -->
                <div class="api-card">
                    <div class="api-header">
                        <h3>📊 Get Attendance History</h3>
                        <p>جلب سجل الحضور لصف معين في تاريخ محدد</p>
                    </div>
                    <div class="api-content">
                        <div class="debug-info">
                            <h4>🔍 معلومات الواجهة</h4>
                            <p><strong>Endpoint:</strong> GET /tv_login/api/get_attendance_history.php</p>
                            <p><strong>Parameters:</strong> token, class_id, date</p>
                            <p><strong>Purpose:</strong> جلب سجل الحضور والغياب لصف معين</p>
                            <p><strong>New Features:</strong> ✅ معلومات الوقت (start_time, end_time, duration)</p>
                            <p><strong>New Features:</strong> ✅ معلومات القاعة (salle_name, salle_id)</p>
                            <p><strong>New Features:</strong> ✅ ترتيب حسب الوقت (ORDER BY start_time)</p>
                        </div>

                        <div class="url-display">
                            <strong>URL:</strong> <?php echo $config['base_url']; ?>/tv_login/api/get_attendance_history.php?token=<?php echo $config['api_token']; ?>&class_id=<?php echo $config['class_id']; ?>&date=<?php echo $config['date']; ?>
                        </div>

                        <div class="test-form">
                            <button class="test-button" onclick="testGetAttendanceHistory()">
                                🧪 اختبار Get Attendance History
                            </button>
                        </div>

                        <div class="loading" id="loading-history">جاري الاختبار...</div>

                        <div class="response-area">
                            <h4>📤 الاستجابة:</h4>
                            <div class="response-content" id="response-history">اضغط على زر الاختبار لبدء الاختبار</div>
                        </div>
                    </div>
                </div>

                <!-- Record Attendance API -->
                <div class="api-card">
                    <div class="api-header">
                        <h3>✍️ Record Attendance</h3>
                        <p>تسجيل الحضور والغياب للطلاب</p>
                    </div>
                    <div class="api-content">
                        <div class="debug-info">
                            <h4>🔍 معلومات الواجهة</h4>
                            <p><strong>Endpoint:</strong> POST /tv_login/api/record_attendance.php</p>
                            <p><strong>Parameters:</strong> token, class_id, subject_id, date, attendance_data</p>
                            <p><strong>Purpose:</strong> تسجيل الحضور والغياب</p>
                            <p><strong>New Features:</strong> ✅ معلومات الوقت والقاعة في الاستجابة</p>
                        </div>

                        <div class="json-example">
<strong>Request Body:</strong>
{
  "token": "<?php echo $config['api_token']; ?>",
  "class_id": <?php echo $config['class_id']; ?>,
  "subject_id": <?php echo $config['subject_id']; ?>,
  "date": "<?php echo $config['date']; ?>",
  "attendance_data": [
    {
      "student_id": 1,
      "status": "present",
      "remarks": "حضور عادي"
    },
    {
      "student_id": 2,
      "status": "absent",
      "remarks": "غياب بدون عذر"
    }
  ]
}
                        </div>

                        <div class="test-form">
                            <button class="test-button" onclick="testRecordAttendance()">
                                🧪 اختبار Record Attendance
                            </button>
                        </div>

                        <div class="loading" id="loading-record">جاري الاختبار...</div>

                        <div class="response-area">
                            <h4>📤 الاستجابة:</h4>
                            <div class="response-content" id="response-record">اضغط على زر الاختبار لبدء الاختبار</div>
                        </div>
                    </div>
                </div>

                <!-- Update Attendance API -->
                <div class="api-card">
                    <div class="api-header">
                        <h3>🔄 Update Attendance</h3>
                        <p>تحديث سجلات الحضور الموجودة</p>
                    </div>
                    <div class="api-content">
                        <div class="debug-info">
                            <h4>🔍 معلومات الواجهة</h4>
                            <p><strong>Endpoint:</strong> PUT /tv_login/api/update_attendance.php</p>
                            <p><strong>Parameters:</strong> token, updates</p>
                            <p><strong>Purpose:</strong> تحديث سجلات الحضور</p>
                            <p><strong>New Features:</strong> ✅ معلومات الوقت والقاعة في التحديثات</p>
                        </div>

                        <div class="json-example">
<strong>Request Body:</strong>
{
  "token": "<?php echo $config['api_token']; ?>",
  "updates": [
    {
      "attendance_id": 123,
      "status": "present",
      "remarks": "تحديث الحالة"
    }
  ]
}
                        </div>

                        <div class="test-form">
                            <button class="test-button" onclick="testUpdateAttendance()">
                                🧪 اختبار Update Attendance
                            </button>
                        </div>

                        <div class="loading" id="loading-update">جاري الاختبار...</div>

                        <div class="response-area">
                            <h4>📤 الاستجابة:</h4>
                            <div class="response-content" id="response-update">اضغط على زر الاختبار لبدء الاختبار</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer">
            <p>🧪 Debug Complete Attendance APIs - Scratch E-School System</p>
            <p>تم إنشاء هذا الملف لاختبار جميع واجهات الحضور والغياب مع معلومات الوقت والقاعة الجديدة</p>
        </div>
    </div>

    <script>
        // Test Get Class Students API
        async function testGetClassStudents() {
            const button = event.target;
            const loading = document.getElementById('loading-students');
            const response = document.getElementById('response-students');
            
            button.disabled = true;
            loading.style.display = 'block';
            response.textContent = 'جاري الاختبار...';
            
            try {
                const url = '<?php echo $config['base_url']; ?>/tv_login/api/get_class_students.php?token=<?php echo $config['api_token']; ?>&class_id=<?php echo $config['class_id']; ?>';
                
                const response_data = await fetch(url);
                const data = await response_data.json();
                
                response.innerHTML = `<span class="success">✅ نجح الاختبار!</span>\n\n<strong>Status:</strong> ${response_data.status}\n<strong>Response:</strong>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${error.message}`;
            } finally {
                button.disabled = false;
                loading.style.display = 'none';
            }
        }

        // Test Get Today Attendance API
        async function testGetTodayAttendance() {
            const button = event.target;
            const loading = document.getElementById('loading-today');
            const response = document.getElementById('response-today');
            
            button.disabled = true;
            loading.style.display = 'block';
            response.textContent = 'جاري الاختبار...';
            
            try {
                const url = '<?php echo $config['base_url']; ?>/tv_login/api/get_today_attendance.php?token=<?php echo $config['api_token']; ?>';
                
                const response_data = await fetch(url);
                const data = await response_data.json();
                
                response.innerHTML = `<span class="success">✅ نجح الاختبار!</span>\n\n<strong>Status:</strong> ${response_data.status}\n<strong>Response:</strong>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${error.message}`;
            } finally {
                button.disabled = false;
                loading.style.display = 'none';
            }
        }

        // Test Get Attendance History API
        async function testGetAttendanceHistory() {
            const button = event.target;
            const loading = document.getElementById('loading-history');
            const response = document.getElementById('response-history');
            
            button.disabled = true;
            loading.style.display = 'block';
            response.textContent = 'جاري الاختبار...';
            
            try {
                const url = '<?php echo $config['base_url']; ?>/tv_login/api/get_attendance_history.php?token=<?php echo $config['api_token']; ?>&class_id=<?php echo $config['class_id']; ?>&date=<?php echo $config['date']; ?>';
                
                const response_data = await fetch(url);
                const data = await response_data.json();
                
                response.innerHTML = `<span class="success">✅ نجح الاختبار!</span>\n\n<strong>Status:</strong> ${response_data.status}\n<strong>Response:</strong>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${error.message}`;
            } finally {
                button.disabled = false;
                loading.style.display = 'none';
            }
        }

        // Test Record Attendance API
        async function testRecordAttendance() {
            const button = event.target;
            const loading = document.getElementById('loading-record');
            const response = document.getElementById('response-record');
            
            button.disabled = true;
            loading.style.display = 'block';
            response.textContent = 'جاري الاختبار...';
            
            try {
                const url = '<?php echo $config['base_url']; ?>/tv_login/api/record_attendance.php';
                const requestBody = {
                    token: '<?php echo $config['api_token']; ?>',
                    class_id: <?php echo $config['class_id']; ?>,
                    subject_id: <?php echo $config['subject_id']; ?>,
                    date: '<?php echo $config['date']; ?>',
                    attendance_data: [
                        {
                            student_id: 1,
                            status: 'present',
                            remarks: 'حضور عادي'
                        },
                        {
                            student_id: 2,
                            status: 'absent',
                            remarks: 'غياب بدون عذر'
                        }
                    ]
                };
                
                const response_data = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestBody)
                });
                
                const data = await response_data.json();
                
                response.innerHTML = `<span class="success">✅ نجح الاختبار!</span>\n\n<strong>Status:</strong> ${response_data.status}\n<strong>Response:</strong>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${error.message}`;
            } finally {
                button.disabled = false;
                loading.style.display = 'none';
            }
        }

        // Test Update Attendance API
        async function testUpdateAttendance() {
            const button = event.target;
            const loading = document.getElementById('loading-update');
            const response = document.getElementById('response-update');
            
            button.disabled = true;
            loading.style.display = 'block';
            response.textContent = 'جاري الاختبار...';
            
            try {
                const url = '<?php echo $config['base_url']; ?>/tv_login/api/update_attendance.php';
                const requestBody = {
                    token: '<?php echo $config['api_token']; ?>',
                    updates: [
                        {
                            attendance_id: 123,
                            status: 'present',
                            remarks: 'تحديث الحالة'
                        }
                    ]
                };
                
                const response_data = await fetch(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestBody)
                });
                
                const data = await response_data.json();
                
                response.innerHTML = `<span class="success">✅ نجح الاختبار!</span>\n\n<strong>Status:</strong> ${response_data.status}\n<strong>Response:</strong>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                response.innerHTML = `<span class="error">❌ فشل الاختبار!</span>\n\n<strong>Error:</strong>\n${error.message}`;
            } finally {
                button.disabled = false;
                loading.style.display = 'none';
            }
        }
    </script>
</body>
</html>
