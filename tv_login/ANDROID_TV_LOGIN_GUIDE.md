## هدفك

بناء منطق تسجيل الدخول كامل لتطبيق Android TV (Kotlin + Java، Android 5.1)، بدون WebSocket، مع تدفق QR → تسجيل الدخول من الهاتف → رجوع توكن API 24 ساعة تلقائياً للتلفاز عبر polling.

## المتطلبات

- Android minSdk 22 (5.1)
- Kotlin + Java
- REST فقط (Polling كل 2 ثانية)

## واجهات الخادم المستخدمة (Server APIs)

- GET `tv_login/create_token.php` → إنشاء QR token
- GET `tv_login/check_token.php?token=QR_TOKEN` → فحص حالة الـ QR وإرجاع `api_token` عند نجاح تسجيل الدخول
- POST `tv_login/logout_token.php` → إنهاء التوكن
- GET `teacher/api/get_courses.php?token=API_TOKEN` → مثال لاستدعاء API بالـ token

ملاحظة: بعد تعديلات الخادم، عند نجاح تسجيل دخول المدرس عبر رابط الـ QR:
- يتم إنشاء API token لمدة 24 ساعة
- يُحفظ في عمود `linked_api_token` بنفس صف الـ QR في `tv_tokens`
- يبدأ `check_token.php` بإرجاع `api_token` عندما تصبح حالة الـ QR `expired`

## إعداد المكتبات في Gradle

```gradle
dependencies {
  implementation "org.jetbrains.kotlinx:kotlinx-coroutines-android:1.7.3"
  implementation "com.squareup.retrofit2:retrofit:2.9.0"
  implementation "com.squareup.retrofit2:converter-gson:2.9.0"
  implementation "com.squareup.okhttp3:okhttp:3.12.12"
  implementation "com.google.zxing:core:3.5.1"
  implementation "androidx.lifecycle:lifecycle-viewmodel-ktx:2.6.2"
  implementation "androidx.lifecycle:lifecycle-runtime-ktx:2.6.2"
}
```

في Android 5.1، HTTP العادي مسموح تلقائياً، لكن يفضّل HTTPS.

## صلاحيات ومانيفست

```xml
<uses-permission android:name="android.permission.INTERNET" />
```

## تهيئة Retrofit/OkHttp (Kotlin)

```kotlin
object NetworkModule {
    private const val BASE_URL = "https://your-domain.com/"

    private val okHttp by lazy {
        okhttp3.OkHttpClient.Builder()
            .readTimeout(10, java.util.concurrent.TimeUnit.SECONDS)
            .connectTimeout(10, java.util.concurrent.TimeUnit.SECONDS)
            .build()
    }

    val retrofit: retrofit2.Retrofit by lazy {
        retrofit2.Retrofit.Builder()
            .baseUrl(BASE_URL)
            .addConverterFactory(retrofit2.converter.gson.GsonConverterFactory.create())
            .client(okHttp)
            .build()
    }
}
```

## نماذج البيانات (Kotlin Data Models)

```kotlin
data class CreateTokenResponse(
    val success: Boolean,
    val token: String?,
    val expires_at: String?,
    val message: String?
)

data class TeacherDto(
    val id: Int?,
    val first_name: String?,
    val last_name: String?,
    val email: String?,
    val username: String?
)

data class CheckTokenResponse(
    val success: Boolean,
    val status: String,              // waiting | expired | invalid | linked
    val token: String?,              // QR token
    val created_at: String?,
    val expires_at: String?,
    val api_token: String?,          // يظهر عندما status = expired بعد نجاح الدخول
    val teacher: TeacherDto?
)

data class BasicResponse(
    val success: Boolean,
    val message: String?
)

data class LogoutRequest(val token: String)
```

## واجهة API (Kotlin Retrofit)

```kotlin
interface TvLoginApi {
    @GET("tv_login/create_token.php")
    suspend fun createToken(): CreateTokenResponse

    @GET("tv_login/check_token.php")
    suspend fun checkToken(@Query("token") token: String): CheckTokenResponse

    @POST("tv_login/logout_token.php")
    suspend fun logout(@Body req: LogoutRequest): BasicResponse

    @GET("teacher/api/get_courses.php")
    suspend fun getCourses(@Query("token") token: String): retrofit2.Response<okhttp3.ResponseBody>
}

fun tvLoginApi(): TvLoginApi =
    NetworkModule.retrofit.create(TvLoginApi::class.java)
```

## توليد QR من رابط تسجيل الدخول (Kotlin)

```kotlin
fun generateQrBitmap(content: String, size: Int = 512): android.graphics.Bitmap {
    val bitMatrix = com.google.zxing.qrcode.QRCodeWriter()
        .encode(content, com.google.zxing.BarcodeFormat.QR_CODE, size, size)

    val bmp = android.graphics.Bitmap.createBitmap(size, size, android.graphics.Bitmap.Config.RGB_565)
    for (x in 0 until size) {
        for (y in 0 until size) {
            bmp.setPixel(x, y, if (bitMatrix.get(x, y)) android.graphics.Color.BLACK else android.graphics.Color.WHITE)
        }
    }
    return bmp
}
```

## تخزين التوكن محلياً (SharedPreferences)

```kotlin
object TokenStore {
    private const val PREF = "auth_prefs"
    private const val KEY = "api_token"

    fun save(context: android.content.Context, token: String) {
        context.getSharedPreferences(PREF, android.content.Context.MODE_PRIVATE)
            .edit().putString(KEY, token).apply()
    }

    fun get(context: android.content.Context): String? =
        context.getSharedPreferences(PREF, android.content.Context.MODE_PRIVATE)
            .getString(KEY, null)

    fun clear(context: android.content.Context) {
        context.getSharedPreferences(PREF, android.content.Context.MODE_PRIVATE)
            .edit().remove(KEY).apply()
    }
}
```

## ViewModel: إنشاء QR + Polling بدون WebSocket

```kotlin
class TvLoginViewModel(
    private val api: TvLoginApi = tvLoginApi()
) : androidx.lifecycle.ViewModel() {

    private var pollingJob: kotlinx.coroutines.Job? = null

    val status = androidx.lifecycle.MutableLiveData<String>()
    val qrBitmap = androidx.lifecycle.MutableLiveData<android.graphics.Bitmap>()
    val loginUrl = androidx.lifecycle.MutableLiveData<String>()
    val apiToken = androidx.lifecycle.MutableLiveData<String>()
    val teacher = androidx.lifecycle.MutableLiveData<TeacherDto>()

    private var currentQrToken: String? = null

    fun startFlow(context: android.content.Context) {
        generateQrAndStartPolling(context)
    }

    private fun generateQrAndStartPolling(context: android.content.Context) {
        viewModelScope.launch(kotlinx.coroutines.Dispatchers.IO) {
            try {
                status.postValue("Generating token...")
                val create = api.createToken()
                val qrToken = create.token ?: throw IllegalStateException("No QR token")
                currentQrToken = qrToken

                val url = "${getBaseUrl()}tv_login/login.php?token=$qrToken"
                loginUrl.postValue(url)
                qrBitmap.postValue(generateQrBitmap(url))
                status.postValue("Waiting for teacher...")

                startPolling(context, qrToken)
            } catch (e: Exception) {
                status.postValue("Error generating token")
            }
        }
    }

    private fun startPolling(context: android.content.Context, qrToken: String) {
        pollingJob?.cancel()
        pollingJob = viewModelScope.launch(kotlinx.coroutines.Dispatchers.IO) {
            while (isActive) {
                try {
                    kotlinx.coroutines.delay(2000)
                    val res = api.checkToken(qrToken)

                    when (res.status) {
                        "waiting" -> status.postValue("Waiting for teacher...")
                        "invalid" -> {
                            status.postValue("Token invalid. Regenerating...")
                            generateQrAndStartPolling(context)
                            return@launch
                        }
                        // بعد تعديلات الخادم: status = expired + api_token موجود عند نجاح الربط
                        "expired" -> {
                            val newApiToken = res.api_token
                            if (!newApiToken.isNullOrEmpty()) {
                                TokenStore.save(context, newApiToken)
                                apiToken.postValue(newApiToken)
                                res.teacher?.let { teacher.postValue(it) }
                                status.postValue("Teacher logged in!")
                                break
                            } else {
                                // انتهت صلاحية QR قبل تسجيل الدخول
                                status.postValue("QR expired. Regenerating...")
                                generateQrAndStartPolling(context)
                                return@launch
                            }
                        }
                        "linked" -> {
                            res.teacher?.let { teacher.postValue(it) }
                            status.postValue("Teacher linked")
                        }
                    }
                } catch (e: Exception) {
                    // أخطاء شبكة مؤقتة
                }
            }
        }
    }

    fun stop() {
        pollingJob?.cancel()
    }

    private fun getBaseUrl(): String = "https://your-domain.com/"
}
```

## Activity بسيطة للـ TV (Kotlin)

```kotlin
class TvLoginActivity : androidx.appcompat.app.AppCompatActivity() {

    private lateinit var vm: TvLoginViewModel
    private lateinit var qrImage: android.widget.ImageView
    private lateinit var statusText: android.widget.TextView
    private lateinit var loginLink: android.widget.TextView

    override fun onCreate(savedInstanceState: android.os.Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_tv_login)

        qrImage = findViewById(R.id.qrImage)
        statusText = findViewById(R.id.statusText)
        loginLink = findViewById(R.id.loginLink)

        vm = androidx.lifecycle.ViewModelProvider(this).get(TvLoginViewModel::class.java)

        vm.qrBitmap.observe(this) { qrImage.setImageBitmap(it) }
        vm.status.observe(this) { statusText.text = it }
        vm.loginUrl.observe(this) { loginLink.text = it }
        vm.apiToken.observe(this) {
            // نجاح: لديك API token. انتقل لواجهة المعلم أو حمّل البيانات
            startActivity(android.content.Intent(this, TeacherHomeActivity::class.java))
            finish()
        }

        vm.startFlow(this)
    }

    override fun onDestroy() {
        super.onDestroy()
        vm.stop()
    }
}
```

### Layout مبسط

```xml
<!-- res/layout/activity_tv_login.xml -->
<LinearLayout xmlns:android="http://schemas.android.com/apk/res/android"
  android:orientation="vertical" android:gravity="center" android:padding="24dp"
  android:layout_width="match_parent" android:layout_height="match_parent">

  <TextView android:id="@+id/statusText"
    android:text="Initializing..." android:textSize="20sp"
    android:layout_width="wrap_content" android:layout_height="wrap_content"/>

  <ImageView android:id="@+id/qrImage"
    android:layout_width="300dp" android:layout_height="300dp"
    android:layout_marginTop="16dp"/>

  <TextView android:id="@+id/loginLink"
    android:layout_width="wrap_content" android:layout_height="wrap_content"
    android:layout_marginTop="8dp"/>
</LinearLayout>
```

## استخدام التوكن لاستدعاء API (Java مثال)

```java
public interface TeacherApi {
    @GET("teacher/api/get_courses.php")
    Call<ResponseBody> getCourses(@Query("token") String apiToken);
}

// في أي Activity/Service:
TeacherApi teacherApi = NetworkModule.INSTANCE.getRetrofit().create(TeacherApi.class);
String token = TokenStore.INSTANCE.get(getApplicationContext());
teacherApi.getCourses(token).enqueue(new Callback<ResponseBody>() {
  @Override public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
    if (response.isSuccessful()) {
      // parse JSON if needed
    } else {
      // التوكن ربما انتهى → أعد تشغيل تدفق TV login
    }
  }
  @Override public void onFailure(Call<ResponseBody> call, Throwable t) { }
});
```

## إنهاء الجلسة (Logout) من التلفاز

```kotlin
suspend fun logoutFromTv(appContext: android.content.Context) {
    val token = TokenStore.get(appContext) ?: return
    tvLoginApi().logout(LogoutRequest(token))
    TokenStore.clear(appContext)
}
```

## معالجة انتهاء صلاحية التوكن

- إذا أعاد أي API رسالة “expired” أو فشل مصادقة:
  - امسح `api_token` من `SharedPreferences`
  - ارجع إلى شاشة TV QR وأعد التدفق

## اختبار التدفق

1. شغّل شاشة TV Login في التطبيق.
2. سيظهر QR مع رابط `tv_login/login.php?token=...`
3. امسح QR من هاتف وادخل بيانات المدرس.
4. بعد النجاح، سيصبح `check_token.php` يعيد `status=expired + api_token`.
5. التطبيق يلتقط `api_token` تلقائياً ويكمل.


