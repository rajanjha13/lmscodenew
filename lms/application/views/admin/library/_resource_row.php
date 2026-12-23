<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="libe-resource" data-resource-id="<?php echo (int) ($r['id'] ?? 0); ?>">
	<div class="url-line">
		<input type="text" name="title" class="libe-r-field" placeholder="Title (e.g. Micro Economics)" value="<?php echo html_escape($r['title'] ?? ''); ?>">
		<input type="url"  name="url"   class="libe-r-field" placeholder="https://drive.google.com/…" value="<?php echo html_escape($r['url'] ?? ''); ?>">
	</div>
	<input type="text" name="tag" class="libe-r-field" placeholder="PDF Notes" value="<?php echo html_escape($r['tag'] ?? 'PDF Notes'); ?>">
	<button type="button" class="del-btn" onclick="libeDeleteResource(this)" title="Delete this PDF / resource"><i class="fas fa-trash" aria-hidden="true"></i><span>Delete</span></button>
</div>
