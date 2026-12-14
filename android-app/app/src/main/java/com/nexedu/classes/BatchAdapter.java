package com.nexedu.classes;

import android.graphics.Paint;
import android.text.TextUtils;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.cardview.widget.CardView;
import androidx.recyclerview.widget.RecyclerView;

import com.bumptech.glide.Glide;
import com.bumptech.glide.load.engine.DiskCacheStrategy;

import java.util.List;

public class BatchAdapter extends RecyclerView.Adapter<BatchAdapter.BatchViewHolder> {

    private static final String TAG = "BatchAdapter";

    private List<MainActivity.BatchModel> batches;
    private OnBatchClickListener listener;

    public interface OnBatchClickListener {
        void onBatchClick(MainActivity.BatchModel batch);
    }

    public BatchAdapter(@NonNull List<MainActivity.BatchModel> batches,
                        @NonNull OnBatchClickListener listener) {
        this.batches = batches;
        this.listener = listener;
    }

    @NonNull
    @Override
    public BatchViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View view = LayoutInflater.from(parent.getContext())
                .inflate(R.layout.item_batch, parent, false);
        return new BatchViewHolder(view);
    }

    @Override
    public void onBindViewHolder(@NonNull BatchViewHolder holder, int position) {
        if (position >= 0 && position < batches.size()) {
            MainActivity.BatchModel batch = batches.get(position);
            holder.bind(batch, listener);
        }
    }

    @Override
    public int getItemCount() {
        return batches != null ? batches.size() : 0;
    }

    @Override
    public long getItemId(int position) {
        return position;
    }

    static class BatchViewHolder extends RecyclerView.ViewHolder {

        CardView cardBatch;
        ImageView imgBatch;
        TextView tvBatchName;
        TextView tvCourseName;

        public BatchViewHolder(@NonNull View itemView) {
            super(itemView);

            cardBatch = itemView.findViewById(R.id.cardBatch);
            imgBatch = itemView.findViewById(R.id.imgBatch);
            tvBatchName = itemView.findViewById(R.id.tvBatchName);
            tvCourseName = itemView.findViewById(R.id.tvCourseName);
        }

        public void bind(MainActivity.BatchModel batch, OnBatchClickListener listener) {
            if (batch == null) {
                Log.e("BatchAdapter", "ERROR: Batch object is null!");
                return;
            }

            String batchName = batch.getBatchName();

            // Load batch image
            if (imgBatch != null) {
                String imageUrl = batch.getBatchImage();
                if (!TextUtils.isEmpty(imageUrl) && !imageUrl.equalsIgnoreCase("null")) {
                    Glide.with(itemView.getContext())
                            .load(imageUrl)
                            .diskCacheStrategy(DiskCacheStrategy.AUTOMATIC)
                            .placeholder(R.drawable.ic_book)
                            .error(R.drawable.ic_book)
                            .centerInside()
                            .dontAnimate()
                            .into(imgBatch);
                } else {
                    // Use book icon as default
                    imgBatch.setImageResource(R.drawable.ic_book);
                }
            }

            if (tvBatchName != null) {
                tvBatchName.setText(batchName);
                tvBatchName.setVisibility(View.VISIBLE);
                Log.d("BatchAdapter", "SUCCESS: Set tvBatchName to: " + batchName);
            } else {
                Log.e("BatchAdapter", "ERROR: tvBatchName is NULL - check layout XML!");
            }

            if (tvCourseName != null) {
                String courseName = batch.getCourseName();
                if (!TextUtils.isEmpty(courseName)) {
                    tvCourseName.setText(courseName);
                    tvCourseName.setVisibility(View.VISIBLE);
                } else {
                    tvCourseName.setVisibility(View.GONE);
                }
            }

            View.OnClickListener clickListener = v -> {
                if (listener != null) {
                    Log.d("BatchAdapter", "CLICK: " + batch.getBatchName());
                    listener.onBatchClick(batch);
                }
            };

            if (cardBatch != null) {
                cardBatch.setOnClickListener(clickListener);
            }
            itemView.setOnClickListener(clickListener);
        }
    }
}
