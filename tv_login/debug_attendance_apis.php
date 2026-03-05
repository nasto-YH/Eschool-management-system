<?php
/**
 * Debug File for Attendance APIs
 * Tests update_attendance and get_attendance_history APIs
 * 
 * API Key: 7e21524a6cffed5eda063dd704af17ba
 * Class ID: 2
 * Subject ID: 3
 */

// Configuration
$config = [
    'api_token' => '7e21524a6cffed5eda063dd704af17ba',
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
    <title>Debug Attendance APIs - Scratch E-School</title>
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
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .config-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin: 30px;
            border: 2px solid #e9ecef;
        }

        .config-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
        }

        .config-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .config-item {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #ddd;
            text-align: center;
        }

        .config-item strong {
            display: block;
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.1em;
        }

        .config-item span {
            color: #3498db;
            font-size: 1.2em;
            font-weight: bold;
        }

        .api-section {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            margin: 30px;
            overflow: hidden;
        }

        .api-header {
            background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
            color: white;
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .api-header h3 {
            margin: 0;
            font-size: 1.3em;
        }

        .api-content {
            padding: 25px;
        }

        .test-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .form-row label {
            font-weight: bold;
            color: #2c3e50;
            min-width: 120px;
        }

        .form-row input, .form-row textarea {
            flex: 1;
            padding: 10px 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-row textarea {
            min-height: 100px;
            resize: vertical;
        }

        .test-button {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
            margin-right: 10px;
        }

        .test-button:hover {
            transform: translateY(-2px);
        }

        .response-section {
            background: #2c3e50;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .response-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .response-header h4 {
            margin: 0;
            color: #3498db;
        }

        .copy-button {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .response-content {
            background: #34495e;
            padding: 15px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.5;
            max-height: 400px;
            overflow-y: auto;
            white-space: pre-wrap;
        }

        .status-success { color: #2ecc71; }
        .status-error { color: #e74c3c; }
        .status-info { color: #3498db; }

        .debug-info {
            background: #e8f4fd;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #3498db;
        }

        .debug-info h4 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .debug-info pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }

        @media (max-width: 768px) {
            .config-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .form-row label {
                min-width: auto;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🐛 Debug Attendance APIs</h1>
            <p>Scratch E-School TV Login System - Testing & Debugging</p>
        </div>

        <!-- Configuration Section -->
        <div class="config-section">
            <h2>⚙️ إعدادات الاختبار</h2>
            <div class="config-grid">
                <div class="config-item">
                    <strong>API Token</strong>
                    <span><?php echo htmlspecialchars($config['api_token']); ?></span>
                </div>
                <div class="config-item">
                    <strong>Class ID</strong>
                    <span><?php echo htmlspecialchars($config['class_id']); ?></span>
                </div>
                <div class="config-item">
                    <strong>Subject ID</strong>
                    <span><?php echo htmlspecialchars($config['subject_id']); ?></span>
                </div>
                <div class="config-item">
                    <strong>Date</strong>
                    <span><?php echo htmlspecialchars($config['date']); ?></span>
                </div>
                <div class="config-item">
                    <strong>Base URL</strong>
                    <span><?php echo htmlspecialchars($config['base_url']); ?></span>
                </div>
            </div>
        </div>

        <!-- Get Attendance History API -->
        <div class="api-section">
            <div class="api-header">
                <h3>📊 Get Attendance History API</h3>
            </div>
            <div class="api-content">
                                 <div class="debug-info">
                     <h4>🔍 معلومات الواجهة</h4>
                     <p><strong>Endpoint:</strong> GET /tv_login/api/get_attendance_history.php</p>
                     <p><strong>Parameters:</strong> token, class_id, date</p>
                     <p><strong>Purpose:</strong> جلب سجل الحضور والغياب لصف معين في تاريخ محدد</p>
                     <p><strong>New Features:</strong> ✅ معلومات الوقت (start_time, end_time, duration)</p>
                 </div>

                <div class="test-form">
                    <div class="form-row">
                        <label>URL:</label>
                        <input type="text" id="getHistoryUrl" readonly value="<?php echo $config['base_url']; ?>/tv_login/api/get_attendance_history.php?token=<?php echo $config['api_token']; ?>&class_id=<?php echo $config['class_id']; ?>&date=<?php echo $config['date']; ?>" />
                    </div>
                    <button class="test-button" onclick="testGetAttendanceHistory()">
                        🚀 اختبار Get Attendance History
                    </button>
                </div>

                <div id="getHistoryResponse" class="response-section" style="display: none;">
                    <div class="response-header">
                        <h4>الاستجابة</h4>
                        <button class="copy-button" onclick="copyResponse('getHistoryResponse')">نسخ</button>
                    </div>
                    <div class="response-content" id="getHistoryResponseContent"></div>
                </div>
            </div>
        </div>

        <!-- Update Attendance API -->
        <div class="api-section">
            <div class="api-header">
                <h3>🔄 Update Attendance API</h3>
            </div>
            <div class="api-content">
                <div class="debug-info">
                    <h4>🔍 معلومات الواجهة</h4>
                    <p><strong>Endpoint:</strong> PUT /tv_login/api/update_attendance.php</p>
                    <p><strong>Parameters:</strong> token, updates (array)</p>
                    <p><strong>Purpose:</strong> تحديث سجلات الحضور والغياب الموجودة</p>
                </div>

                <div class="test-form">
                    <div class="form-row">
                        <label>URL:</label>
                        <input type="text" id="updateAttendanceUrl" readonly value="<?php echo $config['base_url']; ?>/tv_login/api/update_attendance.php" />
                    </div>
                    <div class="form-row">
                        <label>بيانات التحديث (JSON):</label>
                        <textarea id="updateData" placeholder='[{"attendance_id": 123, "status": "present", "remarks": "تحديث الحالة"}]'>[{"attendance_id": 1, "status": "present", "remarks": "تحديث من Debug"}]</textarea>
                    </div>
                    <button class="test-button" onclick="testUpdateAttendance()">
                        🚀 اختبار Update Attendance
                    </button>
                </div>

                <div id="updateAttendanceResponse" class="response-section" style="display: none;">
                    <div class="response-header">
                        <h4>الاستجابة</h4>
                        <button class="copy-button" onclick="copyResponse('updateAttendanceResponse')">نسخ</button>
                    </div>
                    <div class="response-content" id="updateAttendanceResponseContent"></div>
                </div>
            </div>
        </div>

        <!-- Debug Information -->
        <div class="api-section">
            <div class="api-header">
                <h3>🔧 معلومات التصحيح</h3>
            </div>
            <div class="api-content">
                <div class="debug-info">
                    <h4>📋 خطوات الاختبار</h4>
                    <ol>
                        <li><strong>أولاً:</strong> اختبر Get Attendance History لجلب السجلات الموجودة</li>
                        <li><strong>ثانياً:</strong> استخدم attendance_id من النتيجة لتحديث الحضور</li>
                        <li><strong>ثالثاً:</strong> اختبر Get Attendance History مرة أخرى لرؤية التغييرات</li>
                    </ol>
                </div>

                <div class="debug-info">
                    <h4>⚠️ ملاحظات مهمة</h4>
                    <ul>
                        <li>تأكد من أن API Token صالح ومرتبط بمعلم</li>
                        <li>تأكد من أن المعلم يملك صلاحية للصف المحدد</li>
                        <li>attendance_id يجب أن يكون موجوداً في قاعدة البيانات</li>
                        <li>حالات الحضور المتاحة: present, absent, late, excused</li>
                    </ul>
                </div>

                <div class="debug-info">
                    <h4>🐛 استكشاف الأخطاء</h4>
                    <ul>
                        <li><strong>401:</strong> توكن غير صالح أو منتهي الصلاحية</li>
                        <li><strong>403:</strong> المستخدم ليس معلم أو لا يملك صلاحية</li>
                        <li><strong>404:</strong> السجل غير موجود</li>
                        <li><strong>500:</strong> خطأ في الخادم</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Configuration
        const config = {
            apiToken: '<?php echo $config['api_token']; ?>',
            classId: <?php echo $config['class_id']; ?>,
            subjectId: <?php echo $config['subject_id']; ?>,
            baseUrl: '<?php echo $config['base_url']; ?>',
            date: '<?php echo $config['date']; ?>'
        };

        function showResponse(responseId, content, isSuccess = true) {
            const responseDiv = document.getElementById(responseId);
            const contentDiv = document.getElementById(responseId + 'Content');
            
            contentDiv.textContent = JSON.stringify(content, null, 2);
            responseDiv.style.display = 'block';
            
            // Scroll to response
            responseDiv.scrollIntoView({ behavior: 'smooth' });
        }

        function copyResponse(responseId) {
            const content = document.getElementById(responseId + 'Content').textContent;
            navigator.clipboard.writeText(content).then(() => {
                alert('تم نسخ الاستجابة إلى الحافظة!');
            }).catch(() => {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = content;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                alert('تم نسخ الاستجابة إلى الحافظة!');
            });
        }

        async function testGetAttendanceHistory() {
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '🔄 جاري الاختبار...';
            button.disabled = true;
            
            try {
                const url = `${config.baseUrl}/tv_login/api/get_attendance_history.php?token=${config.apiToken}&class_id=${config.classId}&date=${config.date}`;
                
                console.log('Testing Get Attendance History...');
                console.log('URL:', url);
                
                const response = await fetch(url);
                const data = await response.json();
                
                console.log('Response:', data);
                
                showResponse('getHistoryResponse', {
                    status: response.status,
                    statusText: response.statusText,
                    url: url,
                    data: data
                }, response.ok);
                
            } catch (error) {
                console.error('Error:', error);
                showResponse('getHistoryResponse', {
                    error: error.message,
                    type: 'Network Error',
                    url: `${config.baseUrl}/tv_login/api/get_attendance_history.php?token=${config.apiToken}&class_id=${config.classId}&date=${config.date}`
                }, false);
            } finally {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }

        async function testUpdateAttendance() {
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '🔄 جاري الاختبار...';
            button.disabled = true;
            
            const updateData = document.getElementById('updateData').value.trim();
            
            if (!updateData) {
                alert('يرجى إدخال بيانات التحديث');
                button.innerHTML = originalText;
                button.disabled = false;
                return;
            }
            
            let parsedData;
            try {
                parsedData = JSON.parse(updateData);
            } catch (e) {
                alert('بيانات التحديث غير صحيحة. يرجى التأكد من صحة JSON');
                button.innerHTML = originalText;
                button.disabled = false;
                return;
            }
            
            try {
                const url = `${config.baseUrl}/tv_login/api/update_attendance.php`;
                const requestData = {
                    token: config.apiToken,
                    updates: parsedData
                };
                
                console.log('Testing Update Attendance...');
                console.log('URL:', url);
                console.log('Request Data:', requestData);
                
                const response = await fetch(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestData)
                });
                
                const data = await response.json();
                
                console.log('Response:', data);
                
                showResponse('updateAttendanceResponse', {
                    status: response.status,
                    statusText: response.statusText,
                    url: url,
                    request: requestData,
                    data: data
                }, response.ok);
                
            } catch (error) {
                console.error('Error:', error);
                showResponse('updateAttendanceResponse', {
                    error: error.message,
                    type: 'Network Error',
                    url: `${config.baseUrl}/tv_login/api/update_attendance.php`
                }, false);
            } finally {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }

        // Auto-format JSON input
        document.getElementById('updateData').addEventListener('blur', function() {
            try {
                const parsed = JSON.parse(this.value);
                this.value = JSON.stringify(parsed, null, 2);
            } catch (e) {
                // Invalid JSON, leave as is
            }
        });

        // Log configuration on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Debug Configuration:', config);
            console.log('Ready to test Attendance APIs!');
        });
    </script>
</body>
</html>
