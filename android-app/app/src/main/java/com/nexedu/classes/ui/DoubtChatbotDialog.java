package com.nexedu.classes.ui;

import android.app.Activity;
import android.content.Intent;
import android.database.Cursor;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.drawable.GradientDrawable;
import android.graphics.pdf.PdfDocument;
import android.graphics.pdf.PdfRenderer;
import android.net.Uri;
import android.os.ParcelFileDescriptor;
import android.provider.OpenableColumns;
import android.text.TextUtils;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowManager;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ImageButton;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.core.content.ContextCompat;

import com.bumptech.glide.Glide;
import com.google.android.material.bottomsheet.BottomSheetBehavior;
import com.google.android.material.bottomsheet.BottomSheetDialog;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.utils.AppSyncManager;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

import okhttp3.MediaType;
import okhttp3.MultipartBody;
import okhttp3.RequestBody;
import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Floating Ask-Doubt chatbot bottom sheet for students.
 * Batch, subject, and chapter are all optional; supports doubt text plus
 * compressed image/screenshot or PDF uploads (<= 100 MB).
 */
public final class DoubtChatbotDialog {

    private static final long MAX_DOUBT_BYTES = 100L * 1024L * 1024L;

    public interface AttachmentPickCallback {
        void onFilePicked(Uri uri);
    }

    public interface FilePickerHost {
        void pickAttachment(String[] mimeTypes, AttachmentPickCallback callback);
    }

    private DoubtChatbotDialog() {}

    public static void show(Activity activity, ApiService api, String studentId, String token, String batchId, String batchName) {
        show(activity, api, studentId, token, batchId, batchName, null);
    }

    public static void show(Activity activity, ApiService api, String studentId, String token, String batchId, String batchName, FilePickerHost pickerHost) {
        if (activity == null || activity.isFinishing() || TextUtils.isEmpty(studentId)) return;

        BottomSheetDialog dialog = new BottomSheetDialog(activity);
        View view = activity.getLayoutInflater().inflate(R.layout.dialog_doubt_chatbot, null);
        dialog.setContentView(view);
        if (dialog.getWindow() != null) {
            dialog.getWindow().setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE);
        }

        View parent = (View) view.getParent();
        if (parent != null) {
            parent.setBackgroundColor(Color.TRANSPARENT);
            int maxHeight = (int) (activity.getResources().getDisplayMetrics().heightPixels * 0.90f);
            ViewGroup.LayoutParams lp = parent.getLayoutParams();
            lp.height = maxHeight;
            parent.setLayoutParams(lp);
            BottomSheetBehavior<?> beh = BottomSheetBehavior.from(parent);
            beh.setPeekHeight(maxHeight);
            beh.setState(BottomSheetBehavior.STATE_EXPANDED);
        }

        View btnToggleTags = view.findViewById(R.id.btnToggleDoubtTags);
        View llSelectors = view.findViewById(R.id.llDoubtSelectors);
        TextView tvToggleArrow = view.findViewById(R.id.tvToggleDoubtArrow);
        if (btnToggleTags != null && llSelectors != null) {
            btnToggleTags.setOnClickListener(v -> {
                boolean show = llSelectors.getVisibility() != View.VISIBLE;
                llSelectors.setVisibility(show ? View.VISIBLE : View.GONE);
                if (tvToggleArrow != null) {
                    tvToggleArrow.setText(show ? "Hide ▴" : "Show ▾");
                }
            });
        }

        TextView tvBatch = view.findViewById(R.id.tvDoubtBatchTitle);
        ImageButton btnRefresh = view.findViewById(R.id.btnDoubtRefresh);
        ImageButton btnClose = view.findViewById(R.id.btnDoubtClose);
        ScrollView svThread = view.findViewById(R.id.svDoubtThread);
        LinearLayout llMessages = view.findViewById(R.id.llDoubtMessages);
        Spinner spBatch = view.findViewById(R.id.spDoubtBatch);
        Spinner spSubject = view.findViewById(R.id.spDoubtSubject);
        Spinner spChapter = view.findViewById(R.id.spDoubtChapter);
        LinearLayout llFileChip = view.findViewById(R.id.llDoubtFileChip);
        TextView tvFileChip = view.findViewById(R.id.tvDoubtFileChip);
        TextView btnClearFile = view.findViewById(R.id.btnDoubtClearFile);
        ImageButton btnAttach = view.findViewById(R.id.btnDoubtAttach);
        EditText etInput = view.findViewById(R.id.etDoubtInput);
        Button btnSend = view.findViewById(R.id.btnSendDoubt);
        TextView tabAll = view.findViewById(R.id.tabDoubtAll);
        TextView tabPending = view.findViewById(R.id.tabDoubtPending);
        TextView tabSolved = view.findViewById(R.id.tabDoubtSolved);
        LinearLayout llQuickPrompts = view.findViewById(R.id.llQuickPrompts);

        final JSONArray[] latestDoubts = {new JSONArray()};
        final int[] activeFilter = {0}; // 0=All, 1=Pending, 2=Solved
        final boolean[] isLoadingDoubts = {true};

        float dQuick = activity.getResources().getDisplayMetrics().density;
        if (llQuickPrompts != null) {
            String[] prompts = {"Explain this concept", "Notes / PDF doubt", "Mock test question", "Homework help"};
            for (String p : prompts) {
                TextView chip = new TextView(activity);
                chip.setText(p);
                chip.setTextSize(11.5f);
                chip.setTextColor(ContextCompat.getColor(activity, R.color.text_accent));
                GradientDrawable cbg = new GradientDrawable();
                cbg.setColor(ContextCompat.getColor(activity, R.color.bg_chip));
                cbg.setCornerRadius(16 * dQuick);
                cbg.setStroke(Math.round(1 * dQuick), ContextCompat.getColor(activity, R.color.border_subtle));
                chip.setBackground(cbg);
                chip.setPadding(Math.round(11 * dQuick), Math.round(5 * dQuick), Math.round(11 * dQuick), Math.round(5 * dQuick));
                LinearLayout.LayoutParams clp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                clp.rightMargin = Math.round(6 * dQuick);
                chip.setLayoutParams(clp);
                chip.setOnClickListener(v -> {
                    etInput.setText(p + ": ");
                    etInput.setSelection(etInput.getText().length());
                    etInput.requestFocus();
                });
                llQuickPrompts.addView(chip);
            }
        }

        final Runnable refreshFilterTabsAndMessages = () -> {
            int totalCount = 0, pendingCount = 0, solvedCount = 0;
            JSONArray filtered = new JSONArray();
            if (latestDoubts[0] != null) {
                for (int i = 0; i < latestDoubts[0].length(); i++) {
                    JSONObject item = latestDoubts[0].optJSONObject(i);
                    if (item == null) continue;
                    totalCount++;
                    boolean isSolved = item.optInt("status", 0) == 1 || !TextUtils.isEmpty(item.optString("teacherDescription", ""));
                    if (isSolved) solvedCount++; else pendingCount++;
                    if (activeFilter[0] == 0 || (activeFilter[0] == 1 && !isSolved) || (activeFilter[0] == 2 && isSolved)) {
                        filtered.put(item);
                    }
                }
            }
            styleFilterTab(activity, tabAll, "All (" + totalCount + ")", activeFilter[0] == 0);
            styleFilterTab(activity, tabPending, "Pending (" + pendingCount + ")", activeFilter[0] == 1);
            styleFilterTab(activity, tabSolved, "Solved (" + solvedCount + ")", activeFilter[0] == 2);
            renderMessages(activity, llMessages, svThread, filtered, activeFilter[0], isLoadingDoubts[0]);
        };

        if (tabAll != null) tabAll.setOnClickListener(v -> { activeFilter[0] = 0; refreshFilterTabsAndMessages.run(); });
        if (tabPending != null) tabPending.setOnClickListener(v -> { activeFilter[0] = 1; refreshFilterTabsAndMessages.run(); });
        if (tabSolved != null) tabSolved.setOnClickListener(v -> { activeFilter[0] = 2; refreshFilterTabsAndMessages.run(); });
        refreshFilterTabsAndMessages.run();

        ExecutorService bgExec = Executors.newSingleThreadExecutor();
        dialog.setOnDismissListener(d -> bgExec.shutdownNow());

        // Populate enrolled batches + current active batch
        final List<String> batchIds = new ArrayList<>();
        final List<String> batchLabels = new ArrayList<>();
        batchIds.add("");
        batchLabels.add("Batch (Optional — All / General)");

        Map<String, String> batchMap = new LinkedHashMap<>();
        List<MainActivity.BatchModel> cached = AppSyncManager.getCachedEnrolledBatches(activity, studentId);
        if (cached != null) {
            for (MainActivity.BatchModel b : cached) {
                if (b != null && !TextUtils.isEmpty(b.getBatchId())) {
                    batchMap.put(b.getBatchId().trim(), !TextUtils.isEmpty(b.getBatchName()) ? b.getBatchName() : ("Batch #" + b.getBatchId()));
                }
            }
        }
        if (!TextUtils.isEmpty(batchId) && !batchMap.containsKey(batchId.trim())) {
            batchMap.put(batchId.trim(), !TextUtils.isEmpty(batchName) ? batchName : ("Batch #" + batchId));
        }
        for (Map.Entry<String, String> e : batchMap.entrySet()) {
            batchIds.add(e.getKey());
            batchLabels.add(e.getValue());
        }

        ArrayAdapter<String> batchAdapter = new ArrayAdapter<>(activity, R.layout.item_doubt_spinner, batchLabels);
        batchAdapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        spBatch.setAdapter(batchAdapter);

        final String[] selectedBatchId = {TextUtils.isEmpty(batchId) ? "" : batchId.trim()};
        if (!TextUtils.isEmpty(selectedBatchId[0])) {
            int idx = batchIds.indexOf(selectedBatchId[0]);
            if (idx >= 0) spBatch.setSelection(idx);
        }
        tvBatch.setText("All Active Batches");

        final List<String> subjectIds = new ArrayList<>();
        final List<String> subjectNames = new ArrayList<>();
        subjectIds.add("");
        subjectNames.add("Subject (Optional)");

        final List<String> chapterIds = new ArrayList<>();
        final List<String> chapterNames = new ArrayList<>();
        chapterIds.add("");
        chapterNames.add("Topic (Optional)");

        final String[] currentTeacherId = {"0"};
        final File[] preparedFile = {null};
        final String[] preparedMime = {""};
        final String[] preparedDisplayName = {""};
        final boolean[] preparingFile = {false};

        ArrayAdapter<String> subAdapter = new ArrayAdapter<>(activity, R.layout.item_doubt_spinner, subjectNames);
        subAdapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        spSubject.setAdapter(subAdapter);

        ArrayAdapter<String> chapAdapter = new ArrayAdapter<>(activity, R.layout.item_doubt_spinner, chapterNames);
        chapAdapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        spChapter.setAdapter(chapAdapter);

        final Runnable updateChipUi = () -> {
            if (preparedFile[0] != null && preparedFile[0].exists()) {
                llFileChip.setVisibility(View.VISIBLE);
                tvFileChip.setText(preparedDisplayName[0] + " (" + formatSize(preparedFile[0].length()) + ")");
            } else {
                llFileChip.setVisibility(View.GONE);
                tvFileChip.setText("");
            }
        };

        btnClearFile.setOnClickListener(v -> {
            if (preparedFile[0] != null) {
                try { preparedFile[0].delete(); } catch (Exception ignored) {}
            }
            preparedFile[0] = null;
            preparedMime[0] = "";
            preparedDisplayName[0] = "";
            updateChipUi.run();
        });

        btnClose.setOnClickListener(v -> dialog.dismiss());

        final Runnable loadDoubts = () -> {
            if (activity.isFinishing()) return;
            isLoadingDoubts[0] = true;
            if (latestDoubts[0] == null || latestDoubts[0].length() == 0) {
                refreshFilterTabsAndMessages.run();
            }
            api.getDoubtsAsk(studentId, "all", token).enqueue(new Callback<ResponseBody>() {
                @Override
                public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                    if (activity.isFinishing()) return;
                    isLoadingDoubts[0] = false;
                    if (response.body() == null) {
                        refreshFilterTabsAndMessages.run();
                        return;
                    }
                    try {
                        JSONObject json = new JSONObject(response.body().string());
                        JSONArray arr = json.optJSONArray("doubtsData");
                        latestDoubts[0] = (arr != null) ? arr : new JSONArray();
                    } catch (Exception ignored) {}
                    refreshFilterTabsAndMessages.run();
                }

                @Override
                public void onFailure(Call<ResponseBody> call, Throwable t) {
                    if (activity.isFinishing()) return;
                    isLoadingDoubts[0] = false;
                    refreshFilterTabsAndMessages.run();
                }
            });
        };

        final Runnable loadSubjects = () -> {
            subjectIds.clear();
            subjectNames.clear();
            subjectIds.add("");
            subjectNames.add("Subject (Optional)");
            subAdapter.notifyDataSetChanged();

            chapterIds.clear();
            chapterNames.clear();
            chapterIds.add("");
            chapterNames.add("Topic (Optional)");
            chapAdapter.notifyDataSetChanged();
            currentTeacherId[0] = "0";

            if (TextUtils.isEmpty(selectedBatchId[0])) return;

            api.getSubjectList(selectedBatchId[0], studentId, token).enqueue(new Callback<ResponseBody>() {
                @Override
                public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                    if (activity.isFinishing() || response.body() == null) return;
                    try {
                        JSONObject json = new JSONObject(response.body().string());
                        JSONArray arr = json.optJSONArray("subjectData");
                        subjectIds.clear();
                        subjectNames.clear();
                        subjectIds.add("");
                        subjectNames.add("Subject (Optional)");
                        if (arr != null) {
                            for (int i = 0; i < arr.length(); i++) {
                                JSONObject o = arr.optJSONObject(i);
                                if (o == null) continue;
                                String sid = o.optString("subjectId", "");
                                String sname = o.optString("subjectName", "Subject");
                                if (!TextUtils.isEmpty(sid)) {
                                    subjectIds.add(sid);
                                    subjectNames.add(sname);
                                }
                            }
                        }
                        subAdapter.notifyDataSetChanged();
                    } catch (Exception ignored) {}
                }

                @Override
                public void onFailure(Call<ResponseBody> call, Throwable t) {}
            });
        };

        spBatch.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(AdapterView<?> parent1, View view1, int position, long id) {
                String picked = (position >= 0 && position < batchIds.size()) ? batchIds.get(position) : "";
                selectedBatchId[0] = picked;
                tvBatch.setText(position == 0 ? "All Active Batches" : ("All Active Batches • Tag: " + batchLabels.get(position)));
                loadSubjects.run();
            }
            @Override public void onNothingSelected(AdapterView<?> parent1) {}
        });

        spSubject.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(AdapterView<?> parent1, View view1, int position, long id) {
                chapterIds.clear();
                chapterNames.clear();
                chapterIds.add("");
                chapterNames.add("Topic (Optional)");
                chapAdapter.notifyDataSetChanged();
                currentTeacherId[0] = "0";

                if (position <= 0 || position >= subjectIds.size() || TextUtils.isEmpty(selectedBatchId[0])) return;
                String sid = subjectIds.get(position);
                api.getDoubtSubjectDetail(selectedBatchId[0], sid, studentId, token).enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                        if (activity.isFinishing() || response.body() == null) return;
                        try {
                            JSONObject json = new JSONObject(response.body().string());
                            JSONArray arr = json.optJSONArray("subjectData");
                            if (arr != null && arr.length() > 0) {
                                JSONObject row = arr.optJSONObject(0);
                                if (row != null) {
                                    JSONArray teachers = row.optJSONArray("teacherData");
                                    if (teachers != null && teachers.length() > 0) {
                                        JSONObject t0 = teachers.optJSONObject(0);
                                        if (t0 != null) currentTeacherId[0] = t0.optString("id", "0");
                                    }
                                    JSONArray chaps = row.optJSONArray("chapterData");
                                    if (chaps != null) {
                                        for (int i = 0; i < chaps.length(); i++) {
                                            JSONObject ch = chaps.optJSONObject(i);
                                            if (ch == null) continue;
                                            String cid = ch.optString("id", "");
                                            String cname = ch.optString("chapter_name", "");
                                            if (!TextUtils.isEmpty(cid)) {
                                                chapterIds.add(cid);
                                                chapterNames.add(cname);
                                            }
                                        }
                                        chapAdapter.notifyDataSetChanged();
                                    }
                                }
                            }
                        } catch (Exception ignored) {}
                    }
                    @Override public void onFailure(Call<ResponseBody> call, Throwable t) {}
                });
            }
            @Override public void onNothingSelected(AdapterView<?> parent1) {}
        });

        btnRefresh.setOnClickListener(v -> loadDoubts.run());

        if (pickerHost == null) {
            btnAttach.setVisibility(View.GONE);
        } else {
            btnAttach.setOnClickListener(v -> {
                if (preparingFile[0]) return;
                pickerHost.pickAttachment(new String[]{"image/*", "application/pdf"}, uri -> {
                    if (uri == null || activity.isFinishing()) return;
                    preparingFile[0] = true;
                    btnAttach.setEnabled(false);
                    btnSend.setEnabled(false);
                    btnSend.setText("...");
                    bgExec.execute(() -> {
                        try {
                            PreparedAttachment res = compressAttachmentFromUri(activity, uri);
                            activity.runOnUiThread(() -> {
                                preparingFile[0] = false;
                                btnAttach.setEnabled(true);
                                btnSend.setEnabled(true);
                                btnSend.setText("Send");
                                if (res.error != null) {
                                    Toast.makeText(activity, res.error, Toast.LENGTH_LONG).show();
                                    return;
                                }
                                if (preparedFile[0] != null) {
                                    try { preparedFile[0].delete(); } catch (Exception ignored) {}
                                }
                                preparedFile[0] = res.file;
                                preparedMime[0] = res.mime;
                                preparedDisplayName[0] = res.displayName;
                                updateChipUi.run();
                                Toast.makeText(activity, "Ready: " + formatSize(res.file.length()), Toast.LENGTH_SHORT).show();
                            });
                        } catch (Exception e) {
                            activity.runOnUiThread(() -> {
                                preparingFile[0] = false;
                                btnAttach.setEnabled(true);
                                btnSend.setEnabled(true);
                                btnSend.setText("Send");
                                Toast.makeText(activity, "Could not prepare attachment.", Toast.LENGTH_SHORT).show();
                            });
                        }
                    });
                });
            });
        }

        btnSend.setOnClickListener(v -> {
            if (preparingFile[0]) return;
            String desc = etInput.getText() != null ? etInput.getText().toString().trim() : "";
            if (TextUtils.isEmpty(desc) && preparedFile[0] == null) {
                Toast.makeText(activity, "Please enter a doubt or attach an image/PDF.", Toast.LENGTH_SHORT).show();
                return;
            }
            if (preparedFile[0] != null && preparedFile[0].length() > MAX_DOUBT_BYTES) {
                Toast.makeText(activity, "File exceeds 100 MB limit.", Toast.LENGTH_SHORT).show();
                return;
            }

            int sIdx = spSubject.getSelectedItemPosition();
            String subId = (sIdx > 0 && sIdx < subjectIds.size()) ? subjectIds.get(sIdx) : "";
            int cIdx = spChapter.getSelectedItemPosition();
            String chapId = (cIdx > 0 && cIdx < chapterIds.size()) ? chapterIds.get(cIdx) : "";

            btnSend.setEnabled(false);
            btnSend.setText("...");

            Callback<ResponseBody> cb = new Callback<ResponseBody>() {
                @Override
                public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                    if (activity.isFinishing()) return;
                    btnSend.setEnabled(true);
                    btnSend.setText("Send");
                    try {
                        String bodyStr = response.body() != null ? response.body().string() : "";
                        JSONObject json = new JSONObject(bodyStr);
                        if ("true".equalsIgnoreCase(json.optString("status"))) {
                            etInput.setText("");
                            if (preparedFile[0] != null) {
                                try { preparedFile[0].delete(); } catch (Exception ignored) {}
                            }
                            preparedFile[0] = null;
                            preparedMime[0] = "";
                            preparedDisplayName[0] = "";
                            updateChipUi.run();
                            loadDoubts.run();
                        } else {
                            Toast.makeText(activity, json.optString("msg", "Failed to send doubt."), Toast.LENGTH_SHORT).show();
                        }
                    } catch (Exception e) {
                        Toast.makeText(activity, "Could not submit doubt.", Toast.LENGTH_SHORT).show();
                    }
                }

                @Override
                public void onFailure(Call<ResponseBody> call, Throwable t) {
                    if (activity.isFinishing()) return;
                    btnSend.setEnabled(true);
                    btnSend.setText("Send");
                    Toast.makeText(activity, "Network error while sending doubt.", Toast.LENGTH_SHORT).show();
                }
            };

            if (preparedFile[0] != null && preparedFile[0].exists()) {
                MediaType mtText = MediaType.parse("text/plain");
                MediaType mtFile = MediaType.parse(preparedMime[0]);
                RequestBody rbFile = RequestBody.create(preparedFile[0], mtFile);
                MultipartBody.Part part = MultipartBody.Part.createFormData("attachment", preparedFile[0].getName(), rbFile);
                api.doubtsClassAskMultipart(
                        RequestBody.create(studentId, mtText),
                        RequestBody.create(selectedBatchId[0], mtText),
                        RequestBody.create(subId, mtText),
                        RequestBody.create(chapId, mtText),
                        RequestBody.create(currentTeacherId[0], mtText),
                        RequestBody.create(desc, mtText),
                        RequestBody.create(token != null ? token : "", mtText),
                        part
                ).enqueue(cb);
            } else {
                api.doubtsClassAsk(studentId, selectedBatchId[0], subId, chapId, currentTeacherId[0], desc, token)
                        .enqueue(cb);
            }
        });

        dialog.show();
        // Auto-load all doubts immediately on open (spBatch is inside a GONE container so its listener won't fire on open)
        loadDoubts.run();
        if (!TextUtils.isEmpty(selectedBatchId[0])) {
            loadSubjects.run();
        }
    }

    private static final class PreparedAttachment {
        File file;
        String mime;
        String displayName;
        String error;
    }

    private static PreparedAttachment compressAttachmentFromUri(Activity activity, Uri uri) {
        PreparedAttachment out = new PreparedAttachment();
        String origName = queryFileName(activity, uri);
        String mime = activity.getContentResolver().getType(uri);
        String lowerName = origName.toLowerCase(Locale.US);
        boolean isPdf = "application/pdf".equalsIgnoreCase(mime) || lowerName.endsWith(".pdf");
        boolean isImg = (mime != null && mime.startsWith("image/")) || lowerName.endsWith(".jpg") || lowerName.endsWith(".jpeg")
                || lowerName.endsWith(".png") || lowerName.endsWith(".webp") || lowerName.endsWith(".gif");

        if (!isPdf && !isImg) {
            out.error = "Only Image (JPG/PNG/WEBP) screenshots or PDF documents are supported.";
            return out;
        }

        if (isImg) {
            try {
                BitmapFactory.Options bounds = new BitmapFactory.Options();
                bounds.inJustDecodeBounds = true;
                try (InputStream is = activity.getContentResolver().openInputStream(uri)) {
                    BitmapFactory.decodeStream(is, null, bounds);
                }
                int maxDim = 1600;
                int inSample = 1;
                while ((bounds.outWidth / inSample) > maxDim * 2 || (bounds.outHeight / inSample) > maxDim * 2) {
                    inSample *= 2;
                }
                BitmapFactory.Options opts = new BitmapFactory.Options();
                opts.inSampleSize = inSample;
                Bitmap decoded;
                try (InputStream is = activity.getContentResolver().openInputStream(uri)) {
                    decoded = BitmapFactory.decodeStream(is, null, opts);
                }
                if (decoded == null) {
                    out.error = "Unable to decode selected image.";
                    return out;
                }
                int w = decoded.getWidth();
                int h = decoded.getHeight();
                float scale = Math.min(1f, (float) maxDim / Math.max(1, Math.max(w, h)));
                int nw = Math.max(1, Math.round(w * scale));
                int nh = Math.max(1, Math.round(h * scale));
                Bitmap flat = Bitmap.createBitmap(nw, nh, Bitmap.Config.ARGB_8888);
                Canvas canvas = new Canvas(flat);
                canvas.drawColor(Color.WHITE);
                Bitmap scaled = (nw == w && nh == h) ? decoded : Bitmap.createScaledBitmap(decoded, nw, nh, true);
                canvas.drawBitmap(scaled, 0f, 0f, null);
                if (scaled != decoded) scaled.recycle();
                decoded.recycle();

                File dest = new File(activity.getCacheDir(), "doubt_img_" + System.currentTimeMillis() + ".jpg");
                int[] qualities = {78, 62, 45};
                for (int q : qualities) {
                    try (FileOutputStream fos = new FileOutputStream(dest)) {
                        flat.compress(Bitmap.CompressFormat.JPEG, q, fos);
                    }
                    if (dest.length() <= 5L * 1024L * 1024L) break;
                }
                flat.recycle();

                if (dest.length() > MAX_DOUBT_BYTES) {
                    dest.delete();
                    out.error = "Compressed image still exceeds 100 MB limit.";
                    return out;
                }
                out.file = dest;
                out.mime = "image/jpeg";
                out.displayName = stripExt(origName) + ".jpg";
                return out;
            } catch (Exception e) {
                out.error = "Image compression failed.";
                return out;
            }
        }

        // PDF attachment: copy locally and pre-compress oversized scanned PDFs with PdfRenderer -> PdfDocument
        try {
            File rawDest = new File(activity.getCacheDir(), "doubt_raw_" + System.currentTimeMillis() + ".pdf");
            try (InputStream is = activity.getContentResolver().openInputStream(uri);
                 FileOutputStream fos = new FileOutputStream(rawDest)) {
                byte[] buf = new byte[32768];
                int n;
                long total = 0;
                while (is != null && (n = is.read(buf)) > 0) {
                    total += n;
                    if (total > 220L * 1024L * 1024L) {
                        out.error = "PDF file is too large to process on device (limit 100 MB compressed).";
                        rawDest.delete();
                        return out;
                    }
                    fos.write(buf, 0, n);
                }
            }

            File chosen = rawDest;
            // Always try compressing PDFs > 8 MB on-device (smaller PDFs are further compressed by Ghostscript on upload)
            if (rawDest.length() > 8L * 1024L * 1024L) {
                File compPdf = tryCompressPdfPages(activity, rawDest);
                if (compPdf != null && compPdf.exists() && compPdf.length() > 0 && compPdf.length() < rawDest.length()) {
                    rawDest.delete();
                    chosen = compPdf;
                } else if (compPdf != null) {
                    compPdf.delete();
                }
            }

            if (chosen.length() > MAX_DOUBT_BYTES) {
                chosen.delete();
                out.error = "Compressed PDF exceeds the 100 MB maximum file size limit.";
                return out;
            }
            out.file = chosen;
            out.mime = "application/pdf";
            out.displayName = origName.toLowerCase(Locale.US).endsWith(".pdf") ? origName : (origName + ".pdf");
            return out;
        } catch (Exception e) {
            out.error = "Could not process selected PDF.";
            return out;
        }
    }

    private static File tryCompressPdfPages(Activity activity, File srcPdf) {
        ParcelFileDescriptor pfd = null;
        PdfRenderer renderer = null;
        PdfDocument doc = null;
        try {
            pfd = ParcelFileDescriptor.open(srcPdf, ParcelFileDescriptor.MODE_READ_ONLY);
            renderer = new PdfRenderer(pfd);
            int pages = Math.min(renderer.getPageCount(), 80);
            if (pages <= 0) return null;
            doc = new PdfDocument();
            for (int i = 0; i < pages; i++) {
                PdfRenderer.Page page = renderer.openPage(i);
                int maxW = 1100;
                float scale = Math.min(1.5f, (float) maxW / Math.max(1, page.getWidth()));
                int bw = Math.max(1, Math.round(page.getWidth() * scale));
                int bh = Math.max(1, Math.round(page.getHeight() * scale));
                Bitmap bmp = Bitmap.createBitmap(bw, bh, Bitmap.Config.ARGB_8888);
                bmp.eraseColor(Color.WHITE);
                page.render(bmp, null, null, PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY);
                page.close();

                ByteArrayOutputStream jpegStream = new ByteArrayOutputStream();
                bmp.compress(Bitmap.CompressFormat.JPEG, 72, jpegStream);
                bmp.recycle();
                byte[] jb = jpegStream.toByteArray();
                Bitmap decodedJpg = BitmapFactory.decodeByteArray(jb, 0, jb.length);

                PdfDocument.PageInfo info = new PdfDocument.PageInfo.Builder(bw, bh, i + 1).create();
                PdfDocument.Page outPage = doc.startPage(info);
                if (decodedJpg != null) {
                    outPage.getCanvas().drawBitmap(decodedJpg, 0f, 0f, null);
                    decodedJpg.recycle();
                }
                doc.finishPage(outPage);
            }
            File outFile = new File(activity.getCacheDir(), "doubt_comp_" + System.currentTimeMillis() + ".pdf");
            try (FileOutputStream fos = new FileOutputStream(outFile)) {
                doc.writeTo(fos);
            }
            return outFile;
        } catch (Throwable ignored) {
            return null;
        } finally {
            try { if (doc != null) doc.close(); } catch (Exception ignored) {}
            try { if (renderer != null) renderer.close(); } catch (Exception ignored) {}
            try { if (pfd != null) pfd.close(); } catch (Exception ignored) {}
        }
    }

    private static String queryFileName(Activity activity, Uri uri) {
        String name = "attachment";
        try (Cursor c = activity.getContentResolver().query(uri, null, null, null, null)) {
            if (c != null && c.moveToFirst()) {
                int idx = c.getColumnIndex(OpenableColumns.DISPLAY_NAME);
                if (idx >= 0) {
                    String n = c.getString(idx);
                    if (!TextUtils.isEmpty(n)) name = n;
                }
            }
        } catch (Exception ignored) {}
        return name;
    }

    private static String stripExt(String name) {
        int idx = name.lastIndexOf('.');
        return idx > 0 ? name.substring(0, idx) : name;
    }

    private static String formatSize(long bytes) {
        if (bytes >= 1024L * 1024L) {
            return String.format(Locale.US, "%.1f MB", bytes / (1024.0 * 1024.0));
        }
        if (bytes >= 1024L) {
            return Math.round(bytes / 1024.0) + " KB";
        }
        return bytes + " B";
    }

    private static void styleFilterTab(Activity activity, TextView tv, String label, boolean selected) {
        if (tv == null) return;
        float d = activity.getResources().getDisplayMetrics().density;
        tv.setText(label);
        GradientDrawable bg = new GradientDrawable();
        bg.setCornerRadius(16 * d);
        if (selected) {
            bg.setColor(Color.parseColor("#2563EB"));
            tv.setTextColor(Color.WHITE);
        } else {
            bg.setColor(ContextCompat.getColor(activity, R.color.bg_input));
            bg.setStroke(Math.round(1 * d), ContextCompat.getColor(activity, R.color.border_subtle));
            tv.setTextColor(ContextCompat.getColor(activity, R.color.text_secondary));
        }
        tv.setBackground(bg);
    }

    private static void renderMessages(Activity activity, LinearLayout container, ScrollView sv, JSONArray arr, int filterMode, boolean isLoading) {
        container.removeAllViews();
        float d = activity.getResources().getDisplayMetrics().density;
        int screenW = activity.getResources().getDisplayMetrics().widthPixels;
        int maxBubbleW = (int) (screenW * 0.80f);

        if (arr == null || arr.length() == 0) {
            if (isLoading) {
                LinearLayout loadWrap = new LinearLayout(activity);
                loadWrap.setOrientation(LinearLayout.VERTICAL);
                loadWrap.setGravity(Gravity.CENTER);
                loadWrap.setPadding(Math.round(24 * d), Math.round(40 * d), Math.round(24 * d), Math.round(40 * d));
                android.widget.ProgressBar pb = new android.widget.ProgressBar(activity);
                loadWrap.addView(pb);
                TextView tvLoad = new TextView(activity);
                tvLoad.setText("Loading your doubts across all active batches...");
                tvLoad.setTextColor(ContextCompat.getColor(activity, R.color.text_secondary));
                tvLoad.setTextSize(13f);
                tvLoad.setGravity(Gravity.CENTER);
                LinearLayout.LayoutParams llp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                llp.topMargin = Math.round(10 * d);
                tvLoad.setLayoutParams(llp);
                loadWrap.addView(tvLoad);
                container.addView(loadWrap);
                return;
            }
            LinearLayout emptyCard = new LinearLayout(activity);
            emptyCard.setOrientation(LinearLayout.VERTICAL);
            emptyCard.setGravity(Gravity.CENTER);
            GradientDrawable emptyBg = new GradientDrawable();
            emptyBg.setColor(ContextCompat.getColor(activity, R.color.bg_card));
            emptyBg.setCornerRadius(16 * d);
            emptyBg.setStroke(Math.round(1 * d), ContextCompat.getColor(activity, R.color.border_subtle));
            emptyCard.setBackground(emptyBg);
            int ep = Math.round(22 * d);
            emptyCard.setPadding(ep, ep, ep, ep);
            LinearLayout.LayoutParams elp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            elp.topMargin = Math.round(24 * d);
            emptyCard.setLayoutParams(elp);

            ImageView icon = new ImageView(activity);
            icon.setImageResource(R.drawable.ic_chat_doubt);
            icon.setColorFilter(ContextCompat.getColor(activity, R.color.text_accent));
            int iconSize = Math.round(40 * d);
            LinearLayout.LayoutParams ilp = new LinearLayout.LayoutParams(iconSize, iconSize);
            ilp.bottomMargin = Math.round(10 * d);
            icon.setLayoutParams(ilp);
            emptyCard.addView(icon);

            TextView tvTitle = new TextView(activity);
            tvTitle.setText(filterMode == 1 ? "No pending doubts" : (filterMode == 2 ? "No solved doubts yet" : "Need help with a topic?"));
            tvTitle.setTextColor(ContextCompat.getColor(activity, R.color.text_primary));
            tvTitle.setTextSize(15.5f);
            tvTitle.setTypeface(null, android.graphics.Typeface.BOLD);
            tvTitle.setGravity(Gravity.CENTER);
            emptyCard.addView(tvTitle);

            TextView tv = new TextView(activity);
            tv.setText("Type your doubt below or tap a quick prompt. Attach screenshots or PDFs (up to 100 MB) — faculty replies appear right here.");
            tv.setTextColor(ContextCompat.getColor(activity, R.color.text_secondary));
            tv.setTextSize(13f);
            tv.setGravity(Gravity.CENTER);
            LinearLayout.LayoutParams tlp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            tlp.topMargin = Math.round(6 * d);
            tv.setLayoutParams(tlp);
            emptyCard.addView(tv);

            container.addView(emptyCard);
            return;
        }

        int padH = Math.round(13 * d);
        int padV = Math.round(10 * d);
        int gap = Math.round(10 * d);

        for (int i = arr.length() - 1; i >= 0; i--) {
            JSONObject item = arr.optJSONObject(i);
            if (item == null) continue;

            String doubtIdStr = item.optString("doubtId", item.optString("id", ""));
            String bName = item.optString("batchName", "");
            String subName = item.optString("subjectName", "");
            String chName = item.optString("chapterName", "");
            String stuDesc = item.optString("usersDescription", "");
            String tchDesc = item.optString("teacherDescription", "");
            String tchName = item.optString("teacherName", "").trim();
            if (TextUtils.isEmpty(tchName)) tchName = "Faculty";
            String attUrl = item.optString("attachmentUrl", "");
            String attType = item.optString("attachmentType", "");
            String createdAt = item.optString("createAt", item.optString("createdAt", item.optString("date", "")));
            int status = item.optInt("status", 0);
            boolean resolved = (status == 1 || !TextUtils.isEmpty(tchDesc));

            StringBuilder tag = new StringBuilder();
            if (!TextUtils.isEmpty(doubtIdStr)) {
                tag.append("#").append(doubtIdStr).append(" • ");
            }
            if (!TextUtils.isEmpty(bName) && !"General".equalsIgnoreCase(bName)) tag.append(bName);
            if (!TextUtils.isEmpty(subName)) {
                if (tag.length() > 0 && !tag.toString().endsWith("• ")) tag.append(" • ");
                tag.append(subName);
            }
            if (!TextUtils.isEmpty(chName)) {
                if (tag.length() > 0 && !tag.toString().endsWith("• ")) tag.append(" • ");
                tag.append(chName);
            }
            if (tag.length() == 0 || tag.toString().endsWith("• ")) tag.append("General Doubt");

            // Group each doubt + its faculty reply inside a subtle thread container so replies clearly belong to their doubt
            LinearLayout threadCard = new LinearLayout(activity);
            threadCard.setOrientation(LinearLayout.VERTICAL);
            GradientDrawable threadBg = new GradientDrawable();
            threadBg.setColor(ContextCompat.getColor(activity, R.color.bg_card));
            threadBg.setStroke(Math.round(1 * d), ContextCompat.getColor(activity, R.color.border_subtle));
            threadBg.setCornerRadius(16 * d);
            threadCard.setBackground(threadBg);
            int tp = Math.round(10 * d);
            threadCard.setPadding(tp, tp, tp, tp);
            LinearLayout.LayoutParams cardLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            cardLp.bottomMargin = Math.round(12 * d);
            threadCard.setLayoutParams(cardLp);

            // Student bubble (right-aligned, modern rounded blue)
            LinearLayout stuWrap = new LinearLayout(activity);
            stuWrap.setOrientation(LinearLayout.VERTICAL);
            GradientDrawable stuBg = new GradientDrawable();
            stuBg.setColor(Color.parseColor("#1D4ED8"));
            float r = 16 * d;
            float rSmall = 4 * d;
            stuBg.setCornerRadii(new float[]{r, r, r, r, rSmall, rSmall, r, r});
            stuWrap.setBackground(stuBg);
            stuWrap.setPadding(padH, padV, padH, padV);
            stuWrap.setElevation(1 * d);
            LinearLayout.LayoutParams slp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            slp.gravity = Gravity.END;
            slp.leftMargin = Math.round(28 * d);
            slp.bottomMargin = TextUtils.isEmpty(tchDesc) ? 0 : Math.round(8 * d);
            stuWrap.setLayoutParams(slp);

            // Top row inside student bubble: tag + status pill
            LinearLayout metaRow = new LinearLayout(activity);
            metaRow.setOrientation(LinearLayout.HORIZONTAL);
            metaRow.setGravity(Gravity.CENTER_VERTICAL);

            TextView tvMeta = new TextView(activity);
            tvMeta.setText(tag.toString());
            tvMeta.setTextColor(Color.parseColor("#DBEAFE"));
            tvMeta.setTextSize(11f);
            tvMeta.setMaxWidth(maxBubbleW - Math.round(95 * d));
            tvMeta.setEllipsize(TextUtils.TruncateAt.END);
            tvMeta.setMaxLines(1);
            metaRow.addView(tvMeta);

            TextView tvStatus = new TextView(activity);
            tvStatus.setText(resolved ? "Resolved ✓" : "Pending");
            tvStatus.setTextSize(10f);
            tvStatus.setTypeface(null, android.graphics.Typeface.BOLD);
            tvStatus.setTextColor(Color.parseColor(resolved ? "#065F46" : "#92400E"));
            GradientDrawable pillBg = new GradientDrawable();
            pillBg.setColor(Color.parseColor(resolved ? "#D1FAE5" : "#FEF3C7"));
            pillBg.setCornerRadius(10 * d);
            tvStatus.setBackground(pillBg);
            tvStatus.setPadding(Math.round(7 * d), Math.round(2 * d), Math.round(7 * d), Math.round(2 * d));
            LinearLayout.LayoutParams stLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            stLp.leftMargin = Math.round(8 * d);
            tvStatus.setLayoutParams(stLp);
            metaRow.addView(tvStatus);
            stuWrap.addView(metaRow);

            if (!TextUtils.isEmpty(stuDesc)) {
                TextView tvMsg = new TextView(activity);
                tvMsg.setText(stuDesc);
                tvMsg.setTextColor(Color.WHITE);
                tvMsg.setTextSize(14f);
                tvMsg.setLineSpacing(2 * d, 1f);
                tvMsg.setMaxWidth(maxBubbleW);
                LinearLayout.LayoutParams mlp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                mlp.topMargin = Math.round(5 * d);
                tvMsg.setLayoutParams(mlp);
                stuWrap.addView(tvMsg);
            }

            if (!TextUtils.isEmpty(attUrl)) {
                boolean isPdf = "pdf".equalsIgnoreCase(attType) || attUrl.toLowerCase(Locale.US).endsWith(".pdf");
                if (isPdf) {
                    TextView tvPdf = new TextView(activity);
                    tvPdf.setText("📄 Open Attached PDF");
                    tvPdf.setTextColor(Color.WHITE);
                    tvPdf.setTextSize(12.5f);
                    tvPdf.setTypeface(null, android.graphics.Typeface.BOLD);
                    tvPdf.setPadding(Math.round(12 * d), Math.round(7 * d), Math.round(12 * d), Math.round(7 * d));
                    GradientDrawable pdfBg = new GradientDrawable();
                    pdfBg.setColor(Color.parseColor("#3B82F6"));
                    pdfBg.setCornerRadius(10 * d);
                    pdfBg.setStroke(Math.round(1 * d), Color.parseColor("#93C5FD"));
                    tvPdf.setBackground(pdfBg);
                    LinearLayout.LayoutParams plp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                    plp.topMargin = Math.round(8 * d);
                    tvPdf.setLayoutParams(plp);
                    tvPdf.setOnClickListener(v -> {
                        Intent intent = new Intent(activity, PdfViewerActivity.class);
                        intent.putExtra("pdf_url", attUrl);
                        intent.putExtra("pdf_title", "Doubt Attachment PDF");
                        activity.startActivity(intent);
                    });
                    stuWrap.addView(tvPdf);
                } else {
                    androidx.cardview.widget.CardView imgCard = new androidx.cardview.widget.CardView(activity);
                    imgCard.setRadius(12 * d);
                    imgCard.setCardElevation(0f);
                    imgCard.setCardBackgroundColor(ContextCompat.getColor(activity, R.color.bg_card));
                    LinearLayout.LayoutParams clp = new LinearLayout.LayoutParams(Math.round(210 * d), Math.round(145 * d));
                    clp.topMargin = Math.round(8 * d);
                    imgCard.setLayoutParams(clp);

                    ImageView iv = new ImageView(activity);
                    iv.setLayoutParams(new ViewGroup.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
                    iv.setScaleType(ImageView.ScaleType.CENTER_CROP);
                    Glide.with(activity).load(attUrl).into(iv);
                    iv.setOnClickListener(v -> {
                        ImageView big = new ImageView(activity);
                        big.setAdjustViewBounds(true);
                        big.setScaleType(ImageView.ScaleType.FIT_CENTER);
                        Glide.with(activity).load(attUrl).into(big);
                        new AlertDialog.Builder(activity)
                                .setView(big)
                                .setPositiveButton("Close", null)
                                .show();
                    });
                    imgCard.addView(iv);
                    stuWrap.addView(imgCard);
                }
            }

            if (!TextUtils.isEmpty(createdAt)) {
                TextView tvTime = new TextView(activity);
                tvTime.setText(createdAt);
                tvTime.setTextColor(Color.parseColor("#93C5FD"));
                tvTime.setTextSize(10f);
                LinearLayout.LayoutParams tml = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                tml.gravity = Gravity.END;
                tml.topMargin = Math.round(4 * d);
                tvTime.setLayoutParams(tml);
                stuWrap.addView(tvTime);
            }
            threadCard.addView(stuWrap);

            // Faculty Reply bubble (left-aligned, emerald accent card with WhatsApp-style quoted reference)
            if (!TextUtils.isEmpty(tchDesc)) {
                LinearLayout tchWrap = new LinearLayout(activity);
                tchWrap.setOrientation(LinearLayout.VERTICAL);
                GradientDrawable tchBg = new GradientDrawable();
                tchBg.setColor(ContextCompat.getColor(activity, R.color.chat_reply_bg));
                tchBg.setStroke(Math.round(1 * d), ContextCompat.getColor(activity, R.color.chat_reply_border));
                tchBg.setCornerRadii(new float[]{r, r, r, r, r, r, rSmall, rSmall});
                tchWrap.setBackground(tchBg);
                tchWrap.setPadding(padH, padV, padH, padV);
                tchWrap.setElevation(1 * d);
                LinearLayout.LayoutParams tlp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                tlp.gravity = Gravity.START;
                tlp.rightMargin = Math.round(28 * d);
                tchWrap.setLayoutParams(tlp);

                // Clear Faculty Identity Header (Who replied)
                TextView tvFaculty = new TextView(activity);
                String replyHeader = "Replied by " + tchName + (TextUtils.isEmpty(doubtIdStr) ? "" : (" • Doubt #" + doubtIdStr));
                tvFaculty.setText(replyHeader);
                tvFaculty.setTextColor(ContextCompat.getColor(activity, R.color.chat_reply_header));
                tvFaculty.setTextSize(11.5f);
                tvFaculty.setTypeface(null, android.graphics.Typeface.BOLD);
                tchWrap.addView(tvFaculty);

                // WhatsApp-style Quoted Doubt Preview (Which doubt they replied to)
                LinearLayout quoteBox = new LinearLayout(activity);
                quoteBox.setOrientation(LinearLayout.HORIZONTAL);
                GradientDrawable qBg = new GradientDrawable();
                qBg.setColor(ContextCompat.getColor(activity, R.color.bg_input));
                qBg.setCornerRadius(8 * d);
                quoteBox.setBackground(qBg);
                LinearLayout.LayoutParams qlp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                qlp.topMargin = Math.round(6 * d);
                qlp.bottomMargin = Math.round(6 * d);
                quoteBox.setLayoutParams(qlp);

                View accentBar = new View(activity);
                accentBar.setBackgroundColor(ContextCompat.getColor(activity, R.color.chat_reply_header));
                accentBar.setLayoutParams(new LinearLayout.LayoutParams(Math.round(3.5f * d), ViewGroup.LayoutParams.MATCH_PARENT));
                quoteBox.addView(accentBar);

                LinearLayout quoteContent = new LinearLayout(activity);
                quoteContent.setOrientation(LinearLayout.VERTICAL);
                quoteContent.setPadding(Math.round(8 * d), Math.round(5 * d), Math.round(8 * d), Math.round(5 * d));

                TextView tvQuoteLabel = new TextView(activity);
                tvQuoteLabel.setText("Your doubt" + (!TextUtils.isEmpty(bName) && !"General".equalsIgnoreCase(bName) ? (" (" + bName + ")") : ""));
                tvQuoteLabel.setTextColor(ContextCompat.getColor(activity, R.color.chat_reply_header));
                tvQuoteLabel.setTextSize(10.5f);
                tvQuoteLabel.setTypeface(null, android.graphics.Typeface.BOLD);
                quoteContent.addView(tvQuoteLabel);

                TextView tvQuoteSnippet = new TextView(activity);
                String snippet = !TextUtils.isEmpty(stuDesc)
                        ? stuDesc
                        : (!TextUtils.isEmpty(attUrl) ? "📎 Attached file" : "Doubt #" + doubtIdStr);
                tvQuoteSnippet.setText(snippet);
                tvQuoteSnippet.setTextColor(ContextCompat.getColor(activity, R.color.text_secondary));
                tvQuoteSnippet.setTextSize(12f);
                tvQuoteSnippet.setMaxLines(2);
                tvQuoteSnippet.setEllipsize(TextUtils.TruncateAt.END);
                tvQuoteSnippet.setMaxWidth(maxBubbleW - Math.round(30 * d));
                quoteContent.addView(tvQuoteSnippet);

                quoteBox.addView(quoteContent);
                tchWrap.addView(quoteBox);

                TextView tvReply = new TextView(activity);
                tvReply.setText(tchDesc);
                tvReply.setTextColor(ContextCompat.getColor(activity, R.color.chat_reply_text));
                tvReply.setTextSize(14f);
                tvReply.setLineSpacing(2 * d, 1f);
                tvReply.setMaxWidth(maxBubbleW);
                LinearLayout.LayoutParams rlp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                rlp.topMargin = Math.round(2 * d);
                tvReply.setLayoutParams(rlp);
                tchWrap.addView(tvReply);

                threadCard.addView(tchWrap);
            }
            container.addView(threadCard);
        }

        sv.post(() -> sv.fullScroll(View.FOCUS_DOWN));
    }
}
