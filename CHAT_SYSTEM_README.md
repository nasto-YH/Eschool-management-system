# نظام الدردشة المتقدم - Scratch E-School

## نظرة عامة

تم تطوير نظام دردشة متقدم ومتطور بين المعلمين والتلاميذ في نظام Scratch E-School. يوفر النظام تجربة دردشة سلسة ومتقدمة مع ميزات متعددة.

## الميزات الرئيسية

### 🎯 الميزات الأساسية
- **دردشة في الوقت الفعلي** بين المعلم والتلميذ
- **واجهة مستخدم حديثة** ومتجاوبة
- **دعم الملفات المرفقة** (صور، PDF، ملفات نصية)
- **مؤشرات الحالة** (تم الإرسال، تم القراءة)
- **البحث والتصفية** للمحادثات
- **إشعارات الرسائل الجديدة**

### 🎨 الميزات المتقدمة
- **اختيار الرموز التعبيرية** (Emoji Picker)
- **مؤشر الكتابة** (Typing Indicator)
- **تمرير تلقائي** للرسائل الجديدة
- **عرض حالة الاتصال** (متصل/غير متصل)
- **أرشفة المحادثات** مع البحث
- **إحصائيات المحادثة**

## هيكل الملفات

```
teacher/
├── parent_chat.php              # صفحة الدردشة الرئيسية للمعلم
├── parent_chat_window.php       # نافذة الدردشة الفعلية
└── api/
    └── chat_actions.php         # API للتعامل مع إجراءات الدردشة

student/
└── pages/
    └── chat.php                 # صفحة الدردشة للطالب

uploads/
└── chat_files/                  # مجلد الملفات المرفوعة في الدردشة
```

## كيفية الاستخدام

### للمعلمين

1. **الوصول إلى صفحة الدردشة**
   - تسجيل الدخول كمعلم
   - الانتقال إلى `teacher/parent_chat.php`

2. **عرض قائمة التلاميذ**
   - ستظهر قائمة بجميع التلاميذ الذين يدرسهم المعلم
   - يمكن البحث في القائمة
   - عرض عدد الرسائل غير المقروءة

3. **بدء محادثة**
   - النقر على اسم التلميذ
   - النقر على "Open Chat" لفتح نافذة الدردشة

4. **إرسال الرسائل**
   - كتابة الرسالة في مربع النص
   - إرفاق ملفات (اختياري)
   - إضافة رموز تعبيرية
   - النقر على زر الإرسال

### للتلاميذ

1. **الوصول إلى صفحة الدردشة**
   - تسجيل الدخول كطالب
   - الانتقال إلى `student/pages/chat.php`

2. **عرض قائمة المعلمين**
   - ستظهر قائمة بجميع المعلمين الذين يدرسون الطالب
   - يمكن البحث في القائمة
   - عرض عدد الرسائل غير المقروءة

3. **بدء محادثة**
   - النقر على اسم المعلم
   - النقر على "Open Chat" لفتح نافذة الدردشة

## الميزات التقنية

### 🔧 API Endpoints

```php
// إرسال رسالة
POST /teacher/api/chat_actions.php
{
    "action": "send_message",
    "room_id": "123",
    "message": "Hello!",
    "message_type": "text"
}

// جلب الرسائل الجديدة
POST /teacher/api/chat_actions.php
{
    "action": "get_messages",
    "room_id": "123",
    "last_message_id": "456"
}

// تحديث حالة القراءة
POST /teacher/api/chat_actions.php
{
    "action": "mark_read",
    "room_id": "123"
}
```

### 📊 قاعدة البيانات

#### جداول الدردشة
```sql
-- غرف الدردشة
CREATE TABLE chat_rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_name VARCHAR(255),
    room_type ENUM('student_teacher', 'admin_user'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- مشاركون في الغرف
CREATE TABLE chat_room_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT,
    user_id INT,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- الرسائل
CREATE TABLE chat_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT,
    sender_id INT,
    message TEXT,
    message_type ENUM('text', 'file', 'image'),
    file_url VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## الأمان والخصوصية

### 🔒 ميزات الأمان
- **التحقق من الصلاحيات** - فقط المعلمون والتلاميذ المصرح لهم
- **تشفير البيانات** - حماية الرسائل الحساسة
- **حماية من XSS** - تنظيف المدخلات
- **حدود حجم الملفات** - 5MB كحد أقصى
- **أنواع الملفات المسموحة** - صور، PDF، ملفات نصية

### 🛡️ إعدادات الخصوصية
- **رسائل خاصة** - كل محادثة خاصة بين المعلم والتلميذ
- **عدم مشاركة البيانات** - لا يتم مشاركة المحادثات مع أطراف ثالثة
- **حذف تلقائي** - إمكانية حذف الرسائل القديمة

## التخصيص والتطوير

### 🎨 تخصيص الواجهة
```css
/* تخصيص ألوان الدردشة */
.message.sent .message-content {
    background-color: #28a745;
    color: white;
}

.message.received .message-content {
    background-color: white;
    color: #333;
    border: 1px solid #dee2e6;
}
```

### ⚙️ إعدادات متقدمة
```php
// إعدادات الدردشة
$chat_settings = [
    'max_file_size' => 5 * 1024 * 1024, // 5MB
    'allowed_file_types' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'],
    'auto_refresh_interval' => 3000, // 3 seconds
    'typing_indicator_timeout' => 1000, // 1 second
];
```

## استكشاف الأخطاء

### 🔧 المشاكل الشائعة

1. **لا تظهر الرسائل الجديدة**
   - تحقق من اتصال الإنترنت
   - تأكد من أن JavaScript مفعل
   - تحقق من إعدادات المتصفح

2. **لا يمكن إرفاق الملفات**
   - تحقق من حجم الملف (أقل من 5MB)
   - تأكد من نوع الملف المسموح
   - تحقق من صلاحيات المجلد

3. **مشاكل في الأداء**
   - تحقق من إعدادات قاعدة البيانات
   - تأكد من وجود فهارس مناسبة
   - تحقق من إعدادات الخادم

### 📝 سجلات الأخطاء
```php
// تفعيل سجلات الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'logs/chat_errors.log');
```

## التطوير المستقبلي

### 🚀 الميزات المخطط لها
- **دردشة جماعية** - محادثات متعددة المشاركين
- **مكالمات فيديو** - مكالمات مباشرة
- **مشاركة الشاشة** - عرض الشاشة أثناء المحادثة
- **ترجمة فورية** - ترجمة الرسائل تلقائياً
- **ذكاء اصطناعي** - مساعد ذكي للمحادثات

### 📱 تطبيقات الجوال
- تطبيق Android/iOS للدردشة
- إشعارات فورية
- وضع عدم الاتصال

## الدعم والمساعدة

### 📞 معلومات الاتصال
- **البريد الإلكتروني**: support@scratch-eschool.com
- **الهاتف**: +123-456-7890
- **ساعات العمل**: الأحد - الخميس، 9:00 ص - 5:00 م

### 📚 الموارد الإضافية
- [دليل المستخدم الكامل](docs/user_manual.pdf)
- [دليل المطور](docs/developer_guide.pdf)
- [فيديو تعليمي](https://youtube.com/scratch-eschool)

---

**تم تطوير نظام الدردشة بواسطة فريق Scratch E-School**
*آخر تحديث: يناير 2025* 