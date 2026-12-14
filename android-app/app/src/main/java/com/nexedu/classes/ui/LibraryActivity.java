package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Intent;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.cardview.widget.CardView;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.AppSyncManager;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class LibraryActivity extends AppCompatActivity {

    private static final String TAG = "LibraryActivity";

    // Header views
    private ImageView imgBack, imgLogo;
    private TextView tvUserName;

    // Main content
    private ScrollView layoutLibraryOptions;
    private CardView cardBooks, cardNotes, cardTests, cardHomework;

    // Subject/Chapter selection views
    private LinearLayout layoutSubjectSelection;
    private TextView tvTitle, tvSubtitle;
    private ProgressBar progressBar;
    private RecyclerView recyclerView;
    private LinearLayout layoutEmpty;
    private TextView tvEmptyMessage;

    // Bottom navigation
    private LinearLayout navHome, navBatches, navLibrary, navProfile;

    private ApiService apiService;
    private SharedPref sharedPref;

    private String batchId = "", batchName = "", adminId = "", studentId = "";
    private String currentSubjectId = "", currentSubjectName = "";

    private ViewState currentState = ViewState.LIBRARY_HOME;
    private LibraryType currentLibraryType = LibraryType.NONE;

    private List<SubjectModel> subjects = new ArrayList<>();
    private List<ResourceModel> resources = new ArrayList<>();

    private enum ViewState { LIBRARY_HOME, SUBJECTS, RESOURCES }
    private enum LibraryType { NONE, BOOKS, NOTES }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_library);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        loadUserData();
        initializeViews();
        updateUserDisplay();
        setupClickListeners();
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                handleBackPress();
            }
        });
        showLibraryHome();
        applyOpenLibrarySectionFromIntent();

        Log.d(TAG, "==========================================");
        Log.d(TAG, "LibraryActivity Started");
        Log.d(TAG, "Batch ID: " + batchId);
        Log.d(TAG, "Student ID: " + studentId);
        Log.d(TAG, "Admin ID: " + adminId);
        Log.d(TAG, "==========================================");
    }

    private void loadUserData() {
        if (getIntent() != null) {
            batchId = getIntent().getStringExtra(AppConsts.BATCH_ID);
            batchName = getIntent().getStringExtra(AppConsts.BATCH_NAME);
            Log.d(TAG, "Intent data - Batch ID: " + batchId + ", Batch Name: " + batchName);
        }

        if (TextUtils.isEmpty(batchId)) {
            batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
            Log.d(TAG, "Loaded Batch ID from SharedPref: " + batchId);
        }
        if (TextUtils.isEmpty(batchName)) {
            batchName = sharedPref.getStringValue("selected_batch_name", "My Batch");
        }

        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null) {
            studentId = userData.getStudentId();
            adminId = userData.getAdminId();
            Log.d(TAG, "User data - Student ID: " + studentId + ", Admin ID: " + adminId);
        }

        if (TextUtils.isEmpty(studentId)) {
            studentId = sharedPref.getStringValue(AppConsts.STUDENT_ID, "");
        }
        if (TextUtils.isEmpty(adminId)) {
            adminId = sharedPref.getStringValue(AppConsts.IS_ADMIN, "");
        }

        if (TextUtils.isEmpty(batchId)) {
            Log.e(TAG, "WARNING: Batch ID is empty!");
            Toast.makeText(this, "No batch selected. Please go back and select a batch.", Toast.LENGTH_LONG).show();
        }
    }

    private void initializeViews() {
        imgBack = findViewById(R.id.imgBack);
        imgLogo = findViewById(R.id.imgLogo);
        tvUserName = findViewById(R.id.tvUserName);

        layoutLibraryOptions = findViewById(R.id.layoutLibraryOptions);
        cardBooks = findViewById(R.id.cardBooks);
        cardNotes = findViewById(R.id.cardNotes);
        cardTests = findViewById(R.id.cardTests);
        cardHomework = findViewById(R.id.cardHomework);

        layoutSubjectSelection = findViewById(R.id.layoutSubjectSelection);
        tvTitle = findViewById(R.id.tvTitle);
        tvSubtitle = findViewById(R.id.tvSubtitle);
        progressBar = findViewById(R.id.progressBar);
        recyclerView = findViewById(R.id.recyclerView);
        layoutEmpty = findViewById(R.id.layoutEmpty);
        tvEmptyMessage = findViewById(R.id.tvEmptyMessage);

        navHome = findViewById(R.id.navHome);
        navBatches = findViewById(R.id.navBatches);
        navLibrary = findViewById(R.id.navLibrary);
        navProfile = findViewById(R.id.navProfile);

        // Setup RecyclerView with performance optimizations
        LinearLayoutManager layoutManager = new LinearLayoutManager(this);
        recyclerView.setLayoutManager(layoutManager);
        recyclerView.setItemViewCacheSize(20);
        recyclerView.setDrawingCacheEnabled(true);
        recyclerView.setDrawingCacheQuality(View.DRAWING_CACHE_QUALITY_HIGH);

        if (tvSubtitle != null) {
            tvSubtitle.setText(batchName);
        }
    }

    private void updateUserDisplay() {
        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null && tvUserName != null) {
            String fullName = userData.getFullName();
            if (!TextUtils.isEmpty(fullName)) {
                String displayName = fullName.contains(" ") ? fullName.split(" ")[0] : fullName;
                tvUserName.setText("Hi, " + displayName);
            } else {
                tvUserName.setText("Hi, Student");
            }
        } else if (tvUserName != null) {
            tvUserName.setText("Hi, Student");
        }
    }

    private void setupClickListeners() {
        if (imgBack != null) {
            imgBack.setOnClickListener(v -> handleBackPress());
        }

        if (cardBooks != null) {
            cardBooks.setOnClickListener(v -> {
                if (TextUtils.isEmpty(batchId)) {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                    return;
                }
                currentLibraryType = LibraryType.BOOKS;
                Log.d(TAG, "📚 Books card clicked");
                loadSubjects();
            });
        }

        if (cardNotes != null) {
            cardNotes.setOnClickListener(v -> {
                if (TextUtils.isEmpty(batchId)) {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                    return;
                }
                currentLibraryType = LibraryType.NOTES;
                Log.d(TAG, "📝 Notes card clicked");
                loadSubjects();
            });
        }

        if (cardTests != null) {
            cardTests.setOnClickListener(v -> {
                if (TextUtils.isEmpty(batchId)) {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                    return;
                }
                Intent intent = new Intent(this, TestsActivity.class);
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
                startActivity(intent);
            });
        }

        if (cardHomework != null) {
            cardHomework.setOnClickListener(v -> {
                if (TextUtils.isEmpty(batchId)) {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                    return;
                }
                Intent intent = new Intent(this, HomeworkActivity.class);
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
                startActivity(intent);
            });
        }

        if (navHome != null) {
            navHome.setOnClickListener(v -> {
                startActivity(new Intent(this, HomeActivity.class)
                        .putExtra(AppConsts.BATCH_ID, batchId)
                        .setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP));
                finish();
            });
        }

        if (navBatches != null) {
            navBatches.setOnClickListener(v -> {
                // Navigate to My Course page for batch selection
                // Use FLAG_ACTIVITY_CLEAR_TOP to ensure fresh data load
                Intent intent = new Intent(this, MainActivity.class);
                intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
                startActivity(intent);
            });
        }

        if (navProfile != null) {
            navProfile.setOnClickListener(v -> {
                startActivity(new Intent(this, ProfileActivity.class));
            });
        }
    }

    // ================== VIEW STATE MANAGEMENT ==================

    private void showLibraryHome() {
        currentState = ViewState.LIBRARY_HOME;
        layoutLibraryOptions.setVisibility(View.VISIBLE);
        layoutSubjectSelection.setVisibility(View.GONE);

        if (imgBack != null) imgBack.setVisibility(View.GONE);
        if (imgLogo != null) imgLogo.setVisibility(View.VISIBLE);
    }

    /** Deep link from push: skip home cards and open Notes or Books subject list when batch is known. */
    private void applyOpenLibrarySectionFromIntent() {
        if (getIntent() == null) return;
        String section = getIntent().getStringExtra(AppConsts.OPEN_LIBRARY_SECTION);
        if (TextUtils.isEmpty(section)) return;
        if (TextUtils.isEmpty(batchId)) {
            Log.w(TAG, "OPEN_LIBRARY_SECTION set but batch ID is empty");
            return;
        }
        if (AppConsts.LIBRARY_SECTION_NOTES.equalsIgnoreCase(section)) {
            currentLibraryType = LibraryType.NOTES;
            loadSubjects();
        } else if (AppConsts.LIBRARY_SECTION_BOOKS.equalsIgnoreCase(section)) {
            currentLibraryType = LibraryType.BOOKS;
            loadSubjects();
        } else if (AppConsts.LIBRARY_SECTION_HOMEWORK.equalsIgnoreCase(section)) {
            Intent hwIntent = new Intent(this, HomeworkActivity.class);
            hwIntent.putExtra(AppConsts.BATCH_ID, batchId);
            hwIntent.putExtra(AppConsts.BATCH_NAME, batchName);
            startActivity(hwIntent);
        }
    }

    private void showSubjectSelection() {
        currentState = ViewState.SUBJECTS;
        layoutLibraryOptions.setVisibility(View.GONE);
        layoutSubjectSelection.setVisibility(View.VISIBLE);

        if (imgBack != null) imgBack.setVisibility(View.VISIBLE);
        if (imgLogo != null) imgLogo.setVisibility(View.GONE);
    }

    // ================== API CALLS ==================

    private void loadSubjects() {
        showSubjectSelection();
        updateTitle(getLibraryTypeTitle() + " - Select Subject");

        if (TextUtils.isEmpty(batchId)) {
            Log.e(TAG, "Cannot load subjects: Batch ID is empty!");
            showEmpty("Batch ID not found. Please go back and select a batch.");
            return;
        }

        // Instant cache-first rendering
        JSONArray cachedSubjects = AppSyncManager.getCachedLibrarySubjects(this, batchId);
        boolean hasCached = false;
        if (cachedSubjects != null && cachedSubjects.length() > 0) {
            parseSubjectsArray(cachedSubjects);
            if (!subjects.isEmpty()) {
                displaySubjects();
                hasCached = true;
                if (AppSyncManager.isLibrarySubjectsFresh(this, batchId)) {
                    return;
                }
            }
        }

        if (!hasCached) {
            showProgress();
        }

        final boolean hadCached = hasCached;
        apiService.getSubjectList(batchId, studentId, sharedPref.getStringValue(AppConsts.TOKEN, "")).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (!AppSyncManager.isActivityAlive(LibraryActivity.this)) return;
                JSONObject json = AppSyncManager.safeParseJson(response);
                if (json == null) {
                    if (!hadCached) {
                        showEmpty("Server Error: " + response.code());
                    }
                    return;
                }

                if (isStatusSuccess(json)) {
                    JSONArray dataArray = json.optJSONArray("subjectData");
                    if (dataArray == null) dataArray = json.optJSONArray("data");
                    if (dataArray == null) dataArray = json.optJSONArray("subject");

                    if (dataArray != null && dataArray.length() > 0) {
                        AppSyncManager.putCachedLibrarySubjects(LibraryActivity.this, batchId, dataArray);
                        if (currentState == ViewState.SUBJECTS) {
                            parseSubjectsArray(dataArray);
                            displaySubjects();
                        }
                    } else if (!hadCached) {
                        showEmpty("No subjects found for this batch.");
                    }
                } else if (!hadCached) {
                    showEmpty(json.optString("msg", "No subjects available."));
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (!AppSyncManager.isActivityAlive(LibraryActivity.this)) return;
                Log.e(TAG, "Network failure loading subjects", t);
                if (!hadCached) {
                    showEmpty(com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t));
                }
            }
        });
    }

    private void parseSubjectsArray(JSONArray dataArray) {
        subjects.clear();
        if (dataArray == null) return;
        for (int i = 0; i < dataArray.length(); i++) {
            JSONObject obj = dataArray.optJSONObject(i);
            if (obj == null) continue;
            SubjectModel model = new SubjectModel();
            model.id = obj.optString("subjectId",
                    obj.optString("id",
                            obj.optString("subject_id", "")));
            model.name = obj.optString("subjectName",
                    obj.optString("subject_name",
                            obj.optString("name",
                                    obj.optString("title", "Unnamed Subject"))));
            subjects.add(model);
        }
    }

    private void loadResources(String subjectId, String subjectName) {
        currentState = ViewState.RESOURCES;
        currentSubjectId = subjectId;
        currentSubjectName = subjectName;
        updateTitle(getLibraryTypeTitle() + " - " + subjectName);

        if (TextUtils.isEmpty(batchId) || TextUtils.isEmpty(studentId)) {
            showEmpty("Missing batch or student information.");
            return;
        }

        // Instant cache-first rendering + background refresh for new uploads
        JSONObject cachedPayload = AppSyncManager.getCachedNotesAndPdf(this, studentId, batchId);
        boolean hasCached = false;
        if (cachedPayload != null && isStatusSuccess(cachedPayload)) {
            parseAndDisplayResourcesFromPayload(cachedPayload);
            hasCached = true;
        } else {
            showProgress();
        }

        final boolean hadCached = hasCached;
        final String reqSubjectId = subjectId;
        final String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
        apiService.getNotesAndPdf(batchId, studentId, authToken)
                .enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                        if (!AppSyncManager.isActivityAlive(LibraryActivity.this)) return;
                        JSONObject json = AppSyncManager.safeParseJson(response);
                        if (json == null) {
                            if (!hadCached) {
                                showEmpty("Server error: " + response.code());
                            }
                            return;
                        }

                        if (isStatusSuccess(json)) {
                            AppSyncManager.putCachedNotesAndPdf(LibraryActivity.this, studentId, batchId, json);
                            if (currentState == ViewState.RESOURCES && reqSubjectId.equals(currentSubjectId)) {
                                parseAndDisplayResourcesFromPayload(json);
                            }
                        } else if (!hadCached) {
                            showEmpty(json.optString("msg", "No data found."));
                        }
                    }

                    @Override
                    public void onFailure(Call<ResponseBody> call, Throwable t) {
                        if (!AppSyncManager.isActivityAlive(LibraryActivity.this)) return;
                        Log.e(TAG, "Network failure", t);
                        if (!hadCached) {
                            showEmpty("Network failure: " + t.getMessage());
                        }
                    }
                });
    }

    private void parseAndDisplayResourcesFromPayload(JSONObject json) {
        resources.clear();
        JSONArray dataArray = null;
        switch (currentLibraryType) {
            case BOOKS:
                dataArray = json.optJSONArray("bookPdf");
                break;
            case NOTES:
                dataArray = json.optJSONArray("notesPdf");
                break;
        }
        if (dataArray != null && dataArray.length() > 0) {
            for (int i = 0; i < dataArray.length(); i++) {
                JSONObject obj = dataArray.optJSONObject(i);
                if (obj == null) continue;
                String itemSubjectId = obj.optString("subject", "");
                if (itemSubjectId.equals(currentSubjectId)) {
                    ResourceModel model = new ResourceModel();
                    model.id = obj.optString("id", "");
                    model.title = obj.optString("title", "Untitled");
                    String streamUrl = obj.optString("streamUrl", "");
                    String baseUrl = obj.optString("url", "");
                    String fileName = obj.optString("fileName", "");
                    if (!TextUtils.isEmpty(streamUrl)) {
                        model.url = streamUrl;
                    } else if (!TextUtils.isEmpty(baseUrl) && (baseUrl.contains("gdrive_material/") || baseUrl.contains("/stream/") || (!baseUrl.endsWith("/") && (baseUrl.contains("?") || baseUrl.endsWith(".pdf"))))) {
                        model.url = baseUrl;
                    } else if (!TextUtils.isEmpty(baseUrl) && !TextUtils.isEmpty(fileName)) {
                        if (!baseUrl.endsWith("/")) {
                            baseUrl += "/";
                        }
                        model.url = baseUrl + fileName;
                    } else {
                        model.url = !TextUtils.isEmpty(baseUrl) ? baseUrl : "";
                    }
                    model.encrypted = obj.optBoolean("encrypted", false);
                    JSONObject hdrs = obj.optJSONObject("streamHeaders");
                    model.streamAuth = (hdrs != null) ? hdrs.optString("Authorization", "") : "";
                    model.decKey = obj.optString("decKey", "");
                    model.decIv = obj.optString("decIv", "");
                    model.description = "";
                    model.type = currentLibraryType;
                    resources.add(model);
                }
            }
        }
        if (!resources.isEmpty()) {
            displayResources();
        } else {
            showEmpty("No " + getLibraryTypeTitle().toLowerCase() + " found for this subject.");
        }
    }

    // ================= HELPER METHODS =================

    private String getLibraryTypeTitle() {
        switch (currentLibraryType) {
            case BOOKS: return "Books";
            case NOTES: return "Notes";
            default: return "Library";
        }
    }

    private boolean isStatusSuccess(JSONObject json) {
        if (json.has("status")) {
            String s = String.valueOf(json.opt("status"));
            return s.equalsIgnoreCase("true") || s.equals("1") || s.equalsIgnoreCase("success");
        }
        return false;
    }

    private void updateTitle(String title) {
        if (tvTitle != null) tvTitle.setText(title);
    }

    private void showProgress() {
        if (progressBar != null) progressBar.setVisibility(View.VISIBLE);
        if (recyclerView != null) recyclerView.setVisibility(View.GONE);
        if (layoutEmpty != null) layoutEmpty.setVisibility(View.GONE);
    }

    private void hideProgress() {
        if (progressBar != null) progressBar.setVisibility(View.GONE);
    }

    private void showEmpty(String msg) {
        hideProgress();
        if (recyclerView != null) recyclerView.setVisibility(View.GONE);
        if (layoutEmpty != null) layoutEmpty.setVisibility(View.VISIBLE);
        if (tvEmptyMessage != null) tvEmptyMessage.setText(msg);
    }

    // ================= DATA DISPLAY =================

    private void displaySubjects() {
        hideProgress();

        // Filter subjects that have resources
        List<SubjectModel> subjectsWithResources = filterSubjectsWithResources();

        if (subjectsWithResources.isEmpty()) {
            showEmpty("No subjects with " + getLibraryTypeTitle().toLowerCase() + " found.");
            return;
        }

        if (layoutEmpty != null) layoutEmpty.setVisibility(View.GONE);
        if (recyclerView != null) {
            recyclerView.setVisibility(View.VISIBLE);
            recyclerView.setAdapter(new SubjectAdapter(subjectsWithResources,
                    model -> loadResources(model.id, model.name)));
        }
    }

    /**
     * Filter subjects to only show those that have PDFs for the current library type
     */
    private List<SubjectModel> filterSubjectsWithResources() {
        List<SubjectModel> filtered = new ArrayList<>();

        // We need to check which subjects have resources by querying the API response
        // For now, we'll show all subjects and let the resource loading handle empty cases
        // In a future enhancement, you could cache the resource counts per subject

        return subjects; // Show all subjects for now
    }

    private void displayResources() {
        hideProgress();
        if (layoutEmpty != null) layoutEmpty.setVisibility(View.GONE);
        if (recyclerView != null) {
            recyclerView.setVisibility(View.VISIBLE);
            recyclerView.setAdapter(new ResourceAdapter(resources, this::openResource));
        }
    }

    private void openResource(ResourceModel resource) {
        if (TextUtils.isEmpty(resource.url)) {
            Toast.makeText(this, "Resource URL not available", Toast.LENGTH_SHORT).show();
            Log.e(TAG, "❌ Resource URL is empty for: " + resource.title);
            return;
        }

        Log.d(TAG, "🔗 Opening resource: " + resource.title);
        Log.d(TAG, "URL: " + resource.url);

        Intent intent = new Intent(this, PdfViewerActivity.class);
        intent.putExtra("pdf_url", resource.url);
        intent.putExtra("pdf_title", resource.title);
        intent.putExtra("material_type", resource.type == LibraryType.NOTES ? "notes" : "book");
        intent.putExtra("item_id", resource.id);
        intent.putExtra("batch_id", batchId);
        intent.putExtra("stream_auth", resource.streamAuth);
        intent.putExtra("enc_mode", resource.encrypted);
        intent.putExtra("dec_key", resource.decKey);
        intent.putExtra("dec_iv", resource.decIv);
        startActivity(intent);
    }

    private void handleBackPress() {
        if (currentState == ViewState.RESOURCES) {
            loadSubjects();
        } else if (currentState == ViewState.SUBJECTS) {
            showLibraryHome();
        } else {
            finish();
        }
    }

    // ================= MODELS =================

    public static class SubjectModel {
        String id, name;
    }

    public static class ResourceModel {
        String id, title, url, description;
        String streamAuth = "", decKey = "", decIv = "";
        boolean encrypted = false;
        LibraryType type;
    }

    // ================= ADAPTERS =================

    class SubjectAdapter extends RecyclerView.Adapter<SubjectAdapter.ViewHolder> {
        private final List<SubjectModel> list;
        private final OnItemClickListener<SubjectModel> listener;

        SubjectAdapter(List<SubjectModel> list, OnItemClickListener<SubjectModel> listener) {
            this.list = list;
            this.listener = listener;
        }

        @NonNull
        @Override
        public ViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            View view = LayoutInflater.from(parent.getContext())
                    .inflate(R.layout.item_subject, parent, false);
            return new ViewHolder(view);
        }

        @Override
        public void onBindViewHolder(@NonNull ViewHolder holder, int position) {
            holder.bind(list.get(position));
        }

        @Override
        public int getItemCount() {
            return list.size();
        }

        class ViewHolder extends RecyclerView.ViewHolder {
            TextView tvName;

            ViewHolder(View view) {
                super(view);
                tvName = view.findViewById(R.id.tvSubjectName);
            }

            void bind(SubjectModel model) {
                tvName.setText(model.name);
                itemView.setOnClickListener(v -> listener.onClick(model));
            }
        }
    }

    class ResourceAdapter extends RecyclerView.Adapter<ResourceAdapter.ViewHolder> {
        private final List<ResourceModel> list;
        private final OnItemClickListener<ResourceModel> listener;

        ResourceAdapter(List<ResourceModel> list, OnItemClickListener<ResourceModel> listener) {
            this.list = list;
            this.listener = listener;
        }

        @NonNull
        @Override
        public ViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            View view = LayoutInflater.from(parent.getContext())
                    .inflate(R.layout.item_resource, parent, false);
            return new ViewHolder(view);
        }

        @Override
        public void onBindViewHolder(@NonNull ViewHolder holder, int position) {
            holder.bind(list.get(position));
        }

        @Override
        public int getItemCount() {
            return list.size();
        }

        class ViewHolder extends RecyclerView.ViewHolder {
            TextView tvTitle, tvDesc;
            ImageView imgIcon;

            ViewHolder(View view) {
                super(view);
                tvTitle = view.findViewById(R.id.tvResourceTitle);
                tvDesc = view.findViewById(R.id.tvResourceDescription);
                imgIcon = view.findViewById(R.id.imgResourceIcon);
            }

            void bind(ResourceModel model) {
                if (tvTitle != null) {
                    tvTitle.setText(model.title);
                }

                if (tvDesc != null) {
                    if (!TextUtils.isEmpty(model.description)) {
                        tvDesc.setText(model.description);
                        tvDesc.setVisibility(View.VISIBLE);
                    } else {
                        tvDesc.setVisibility(View.GONE);
                    }
                }

                if (imgIcon != null) {
                    int iconRes = R.drawable.ic_pdf;
                    switch (model.type) {
                        case BOOKS:
                            iconRes = R.drawable.ic_book;
                            break;
                        case NOTES:
                            iconRes = R.drawable.ic_notes;
                            break;
                    }
                    imgIcon.setImageResource(iconRes);
                }

                itemView.setOnClickListener(v -> listener.onClick(model));
            }
        }
    }

    interface OnItemClickListener<T> {
        void onClick(T item);
    }
}
