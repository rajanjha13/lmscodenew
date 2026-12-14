<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video - <?= htmlspecialchars($video_title ?? 'Player') ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #000;
            font-family: Arial, sans-serif;
            overflow: hidden;
        }
        .video-container {
            width: 100vw;
            height: 100vh;
            background: #000;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .video-wrapper {
            width: 100%;
            max-width: 1000px;
            height: 80vh;
        }
        .video-wrapper iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .video-title {
            position: absolute;
            top: 20px;
            left: 20px;
            color: white;
            background: rgba(0,0,0,0.7);
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 16px;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <?php if(isset($video_title)): ?>
        <div class="video-title"><?= htmlspecialchars($video_title) ?></div>
    <?php endif; ?>
    
    <div class="video-container">
        <div class="video-wrapper">
            <?php if(isset($iframe_url)): ?>
                <iframe 
                    src="<?= $iframe_url ?>" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                ></iframe>
            <?php else: ?>
                <div style="color: white; text-align: center;">
                    Video not available
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Simple security measures
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F12') {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>