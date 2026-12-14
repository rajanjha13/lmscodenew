<?php 
// Simple PDF.js Viewer with IP Watermark
$user_ip = $this->input->ip_address();
$student_watermark = isset($watermark_text) ? trim($watermark_text) : '';

// Handle proxy/forwarded IP
if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
    $user_ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $user_ip = trim($ips[0]);
}

// Get the PDF file name from file-view URL
// If file_name is a URL like "https://app.nexedu.org/student/file-view/book/3"
// We need to extract actual file or use it directly
$pdf_url = isset($file_name) ? trim($file_name) : '';

// If it's a controller route (contains 'file-view'), keep it as is for PDF.js
// Otherwise construct full URL
if (strpos($pdf_url, 'file-view') !== false || strpos($pdf_url, 'http') === 0) {
    // It's already a full URL or controller route
    $pdf_file = $pdf_url;
} else {
    // It's a relative path, convert to full URL
    $pdf_file = base_url($pdf_url);
}

$viewer_watermark = $student_watermark !== '' ? $student_watermark : $user_ip;
?>

<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_video_manager">
		<div class="pdfjs-viewer-container">
			<!-- PDF Toolbar -->
			<div class="pdfjs-toolbar">
				<div class="toolbar-left" style="display:flex;align-items:center;gap:12px;">
					<button type="button" onclick="if(window.opener){window.close();}else if(window.history.length>1){window.history.back();}else{window.location.href='<?php echo base_url('student/book'); ?>';}" class="toolbar-btn" style="background:#f1f5f9;color:#0f172a;border:1px solid #cbd5e1;padding:6px 12px;border-radius:8px;font-weight:600;font-size:13px;display:inline-flex;align-items:center;gap:6px;cursor:pointer;" title="Close / Back">
						<i class="fas fa-arrow-left"></i> Back
					</button>
					<div class="page-info">
						<span id="total-pages">-- pages</span>
					</div>
				</div>
				
				<div class="toolbar-center">
					<button id="zoom-out-btn" class="toolbar-btn" title="Zoom Out">
						<i class="fas fa-minus"></i>
					</button>
					<select id="zoom-level" class="zoom-select">
						<option value="100" selected>100%</option>
						<option value="75">75%</option>
						<option value="125">125%</option>
						<option value="150">150%</option>
					</select>
					<button id="zoom-in-btn" class="toolbar-btn" title="Zoom In">
						<i class="fas fa-plus"></i>
					</button>
				</div>
				
				<div class="toolbar-right">
					<button id="fullscreen-btn" class="toolbar-btn" title="Fullscreen">
						<i class="fas fa-expand"></i>
					</button>
				</div>
			</div>
			
			<!-- PDF Canvas Container -->
			<div class="pdfjs-canvas-container" id="viewer-container">
				<!-- PDF pages will be rendered here -->
			</div>
			
			<!-- Watermark overlay -->
			<div class="pdfjs-watermark-overlay" id="watermark-overlay">
				<div class="watermark-grid" id="watermark-grid"></div>
			</div>
		</div>	
	</div>
</section>

<style>
/* Full-viewport clean PDF viewer mode (hide portal header, sidebar & mobile bottom nav) */
.edu_top_header,
.edu_left_header,
.edu_header_sidebar,
.edu_bottom_navbar,
.edu_bottom_nav,
.edu_mobile_nav,
.edu_admin_footer,
.nex-mobile-bottom-nav,
nav.mobile-bottom-nav {
	display: none !important;
}
.edu_admin_content,
.edu_admin_right {
	padding: 0 !important;
	margin: 0 !important;
	max-width: 100% !important;
	width: 100% !important;
}
.zoom-select {
	min-width: 82px !important;
	padding: 5px 10px !important;
	color: #0f172a !important;
	background: #ffffff !important;
	border: 1px solid #cbd5e1 !important;
	border-radius: 6px !important;
	font-weight: 600 !important;
}
.pdfjs-viewer-container {
	width: 100%;
	height: 100vh !important;
	background: #f0f0f0;
	display: flex;
	flex-direction: column;
	border-radius: 0;
	overflow: hidden;
	box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
	position: relative;
}

.pdfjs-toolbar {
	display: flex;
	justify-content: space-between;
	align-items: center;
	padding: 10px 15px;
	background: white;
	border-bottom: 1px solid #ddd;
	gap: 15px;
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
	position: sticky;
	top: 0;
	z-index: 20;
}

.toolbar-left, .toolbar-center, .toolbar-right {
	display: flex;
	align-items: center;
	gap: 8px;
}

.page-info {
	display: flex;
	align-items: center;
	gap: 5px;
	font-size: 14px;
	color: #333;
	min-width: 120px;
}

.separator {
	opacity: 0.6;
}

.toolbar-btn {
	padding: 8px 12px;
	background: #007bff;
	color: white;
	border: none;
	border-radius: 4px;
	cursor: pointer;
	font-size: 14px;
	transition: all 0.3s ease;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	min-width: 36px;
	min-height: 36px;
}

.toolbar-btn:hover {
	background: #0056b3;
	box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.toolbar-btn:disabled {
	background: #ccc;
	cursor: not-allowed;
	opacity: 0.6;
}

.zoom-select {
	padding: 6px 10px;
	border: 1px solid #ccc;
	border-radius: 4px;
	font-size: 13px;
	background: white;
	cursor: pointer;
}

.pdfjs-canvas-container {
	flex: 1;
	overflow: auto;
	display: block;
	padding: 20px;
	background: #e8e8e8;
	position: relative;
}

.pdfjs-page {
	margin: 0 auto 18px auto;
	box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
	background: white;
	width: fit-content;
	max-width: 100%;
}

.pdfjs-page canvas {
	display: block;
	max-width: 100%;
	height: auto;
}

.pdfjs-watermark-overlay {
	position: fixed;
	top: 0;
	left: 0;
	width: 100%;
	height: 100%;
	pointer-events: none;
	z-index: 1000;
	opacity: 0.18;
	display: block;
	overflow: hidden;
}

.watermark-grid {
	position: absolute;
	top: -10%;
	left: -10%;
	width: 120%;
	height: 120%;
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
	grid-auto-rows: 140px;
}

.watermark-text {
	font-size: 24px;
	font-weight: bold;
	color: rgba(80, 80, 80, 0.55);
	transform: rotate(-45deg);
	white-space: nowrap;
	font-family: Arial, sans-serif;
	letter-spacing: 2px;
	align-self: center;
	justify-self: center;
}

.pdfjs-canvas-container,
.pdfjs-toolbar {
	-webkit-user-select: none;
	-moz-user-select: none;
	user-select: none;
}

.pdf-loading {
	position: absolute;
	top: 50%;
	left: 50%;
	transform: translate(-50%, -50%);
	background: white;
	padding: 30px;
	border-radius: 8px;
	text-align: center;
	z-index: 100;
}

.spinner {
	border: 4px solid #f3f3f3;
	border-top: 4px solid #007bff;
	border-radius: 50%;
	width: 40px;
	height: 40px;
	animation: spin 1s linear infinite;
	margin: 20px auto;
}

@keyframes spin {
	0% { transform: rotate(0deg); }
	100% { transform: rotate(360deg); }
}

.pdf-error {
	padding: 20px;
	background: #f8d7da;
	border: 1px solid #f5c6cb;
	color: #721c24;
	border-radius: 4px;
	margin: 20px;
	text-align: center;
}

.pdfjs-viewer-container.fullscreen {
	position: fixed;
	top: 0;
	left: 0;
	right: 0;
	bottom: 0;
	width: 100%;
	height: 100%;
	z-index: 9999;
	border-radius: 0;
	height: 100vh !important;
}

@media (max-width: 768px) {
	.pdfjs-toolbar {
		padding: 8px 10px;
		gap: 10px;
		flex-wrap: wrap;
	}
	
	.toolbar-btn {
		padding: 6px 8px;
		font-size: 12px;
	}
	
	.watermark-text {
		font-size: 16px;
		letter-spacing: 1px;
	}
}

@media print {
	.pdfjs-viewer-container,
	.pdfjs-toolbar {
		display: none !important;
	}
}
</style>

<!-- PDF.js Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous"></script>

<script>
// Simple PDF Viewer - Works with controller-routed PDFs
(function() {
	'use strict';
	
	console.log('PDF Viewer Script Loading...');
	
	// Configure PDF.js
	if (typeof pdfjsLib !== 'undefined') {
		pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
		console.log('PDF.js worker configured');
	}
	
	// Get PDF path - this can be a direct file URL or a controller route
	const pdfPath = '<?php echo isset($pdf_file) ? str_replace("'", "\\'", htmlspecialchars($pdf_file)) : ''; ?>';
	
	console.log('PDF Path:', pdfPath);
	console.log('PDF Path Length:', pdfPath.length);
	console.log('PDF Path Type:', pdfPath.includes('file-view') ? 'Controller Route' : 'Direct File');
	
	const state = {
		pdfPath: pdfPath,
		totalPages: 0,
		pdfDocument: null,
		zoom: 1,
		rendering: false,
		pageCache: new Map(),
		pageSizes: new Map(),
		pageRendering: new Set(),
		observer: null,
		zoomTimer: null
	};
	
	const elements = {
		container: document.getElementById('viewer-container'),
		totalPages: document.getElementById('total-pages'),
		zoomIn: document.getElementById('zoom-in-btn'),
		zoomOut: document.getElementById('zoom-out-btn'),
		zoomSelect: document.getElementById('zoom-level'),
		fullscreenBtn: document.getElementById('fullscreen-btn')
	};
	
	console.log('DOM Elements Ready:', {
		container: !!elements.container,
		zoomIn: !!elements.zoomIn,
		zoomOut: !!elements.zoomOut
	});

	function buildWatermarkGrid() {
		const grid = document.getElementById('watermark-grid');
		if (!grid) return;
		grid.innerHTML = '';
		const watermarkText = '<?php echo str_replace("'", "\\'", htmlspecialchars($viewer_watermark)); ?>';
		for (let i = 0; i < 60; i++) {
			const item = document.createElement('div');
			item.className = 'watermark-text';
			item.textContent = watermarkText;
			grid.appendChild(item);
		}
	}
	
	// Security: Prevent context menu and copying
	document.addEventListener('contextmenu', e => e.preventDefault());
	document.addEventListener('copy', e => e.preventDefault());
	document.addEventListener('cut', e => e.preventDefault());
	document.addEventListener('dragstart', e => e.preventDefault());

	window.addEventListener('beforeprint', function(e) {
		if (e && typeof e.preventDefault === 'function') {
			e.preventDefault();
		}
		return false;
	});
	
	function showError(msg) {
		console.error('PDF Error:', msg);
		if (elements.container) {
			elements.container.innerHTML = `<div class="pdf-error"><h3>Error Loading PDF</h3><p>${msg}</p><p style="font-size:11px; color:#666; margin-top:10px;">URL: ${pdfPath}</p></div>`;
		}
	}
	
	function showLoading() {
		if (elements.container) {
			elements.container.innerHTML = '<div class="pdf-loading"><div class="spinner"></div><p>Loading PDF...</p></div>';
		}
	}

	function getContainerWidth() {
		if (!elements.container) return 800;
		return Math.max(300, elements.container.clientWidth - 40);
	}

	function setPagePlaceholderSize(pageDiv, pageNum) {
		const containerWidth = getContainerWidth();
		const size = state.pageSizes.get(pageNum);
		if (size) {
			const width = Math.round(size.width * state.zoom);
			const height = Math.round(size.height * state.zoom);
			pageDiv.style.width = width + 'px';
			pageDiv.style.minHeight = height + 'px';
		} else {
			const height = Math.round(containerWidth * 1.414);
			pageDiv.style.width = containerWidth + 'px';
			pageDiv.style.minHeight = height + 'px';
		}
	}

	function createPageShells() {
		if (!elements.container) return;
		elements.container.innerHTML = '';
		const frag = document.createDocumentFragment();
		for (let pgNum = 1; pgNum <= state.totalPages; pgNum++) {
			const pageDiv = document.createElement('div');
			pageDiv.className = 'pdfjs-page';
			pageDiv.dataset.pageNumber = String(pgNum);
			setPagePlaceholderSize(pageDiv, pgNum);
			frag.appendChild(pageDiv);
		}
		elements.container.appendChild(frag);
	}

	async function renderPage(pageNum, force) {
		if (!state.pdfDocument || state.pageRendering.has(pageNum)) return;
		const cache = state.pageCache.get(pageNum);
		if (cache && cache.scale === state.zoom && !force) return;

		state.pageRendering.add(pageNum);
		try {
			const page = await state.pdfDocument.getPage(pageNum);
			const viewport = page.getViewport({ scale: state.zoom });
			if (!state.pageSizes.has(pageNum)) {
				const baseViewport = page.getViewport({ scale: 1 });
				state.pageSizes.set(pageNum, { width: baseViewport.width, height: baseViewport.height });
			}

			const pageDiv = elements.container.querySelector(`.pdfjs-page[data-page-number="${pageNum}"]`);
			if (!pageDiv) return;

			const canvas = document.createElement('canvas');
			canvas.width = viewport.width;
			canvas.height = viewport.height;
			const context = canvas.getContext('2d');

			await page.render({
				canvasContext: context,
				viewport: viewport
			}).promise;

			pageDiv.innerHTML = '';
			pageDiv.style.width = viewport.width + 'px';
			pageDiv.style.minHeight = viewport.height + 'px';
			pageDiv.appendChild(canvas);

			state.pageCache.set(pageNum, { scale: state.zoom });
		} catch (error) {
			console.error('Page render error:', error);
		} finally {
			state.pageRendering.delete(pageNum);
		}
	}

	function renderVisiblePages(force) {
		if (!elements.container) return;
		const pageDivs = elements.container.querySelectorAll('.pdfjs-page');
		pageDivs.forEach(pageDiv => {
			const pageNum = parseInt(pageDiv.dataset.pageNumber || '0', 10);
			if (!pageNum) return;
			setPagePlaceholderSize(pageDiv, pageNum);
		});

		const visible = elements.container.querySelectorAll('.pdfjs-page[data-visible="true"]');
		visible.forEach(pageDiv => {
			const pageNum = parseInt(pageDiv.dataset.pageNumber || '0', 10);
			if (pageNum) {
				renderPage(pageNum, force);
			}
		});
	}

	function setupObserver() {
		if (!elements.container) return;
		if (state.observer) {
			state.observer.disconnect();
		}
		state.observer = new IntersectionObserver((entries) => {
			entries.forEach(entry => {
				const pageDiv = entry.target;
				const pageNum = parseInt(pageDiv.dataset.pageNumber || '0', 10);
				if (!pageNum) return;
				if (entry.isIntersecting) {
					pageDiv.dataset.visible = 'true';
					renderPage(pageNum, false);
				} else {
					pageDiv.dataset.visible = 'false';
				}
			});
		}, {
			root: elements.container,
			rootMargin: '600px 0px',
			threshold: 0.1
		});

		const pageDivs = elements.container.querySelectorAll('.pdfjs-page');
		pageDivs.forEach(pageDiv => state.observer.observe(pageDiv));
	}

	function scheduleZoomRender() {
		if (state.zoomTimer) {
			clearTimeout(state.zoomTimer);
		}
		state.zoomTimer = setTimeout(() => {
			renderVisiblePages(true);
		}, 120);
	}
	
	async function loadPDF() {
		try {
			console.log('Starting PDF load...');
			
			if (!pdfPath || pdfPath.trim().length === 0) {
				showError('No PDF file path provided');
				return;
			}
			
			if (typeof pdfjsLib === 'undefined') {
				console.log('PDF.js library not loaded, retrying...');
				showError('PDF.js library not loaded');
				return;
			}
			
			showLoading();
			console.log('Loading PDF from:', pdfPath);
			
			let pdf;
			try {
				const loadingTask = pdfjsLib.getDocument({
					url: pdfPath,
					withCredentials: true,
					rangeChunkSize: 65536,
					disableAutoFetch: false,
					disableStream: false
				});
				loadingTask.onProgress = function (prog) {
					const statusEl = elements.container ? elements.container.querySelector('.pdf-loading p') : null;
					if (statusEl && prog && prog.loaded > 0) {
						const mb = (prog.loaded / (1024 * 1024)).toFixed(2);
						statusEl.textContent = prog.total > 0
							? `Loading Page 1... ${Math.min(99, Math.round((prog.loaded / prog.total) * 100))}% (${mb} MB)`
							: `Loading Page 1... ${mb} MB`;
					}
				};
				pdf = await loadingTask.promise;
			} catch (rangeErr) {
				console.warn('Range PDF load fallback to full fetch:', rangeErr);
				const response = await fetch(pdfPath, {
					credentials: 'include',
					headers: { 'Accept': 'application/pdf' }
				});
				if (!response.ok) {
					throw new Error(`HTTP ${response.status}: ${response.statusText}`);
				}
				let arrayBuffer;
				if (response.body && response.body.getReader) {
					const total = parseInt(response.headers.get('Content-Length') || '0', 10);
					const reader = response.body.getReader();
					const chunks = [];
					let received = 0;
					const statusEl = elements.container ? elements.container.querySelector('.pdf-loading p') : null;
					while (true) {
						const { done, value } = await reader.read();
						if (done) break;
						chunks.push(value);
						received += value.byteLength;
						if (statusEl) {
							const mb = (received / (1024 * 1024)).toFixed(2);
							statusEl.textContent = total > 0
								? `Loading PDF... ${Math.min(99, Math.round((received / total) * 100))}% (${mb} MB)`
								: `Loading PDF... ${mb} MB`;
						}
					}
					const combined = new Uint8Array(received);
					let offset = 0;
					for (const chunk of chunks) {
						combined.set(chunk, offset);
						offset += chunk.byteLength;
					}
					arrayBuffer = combined.buffer;
				} else {
					arrayBuffer = await response.arrayBuffer();
				}
				pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
			}
			
			console.log('PDF parsed successfully');
			
			state.pdfDocument = pdf;
			state.totalPages = pdf.numPages;
			
			console.log('Total pages:', state.totalPages);
			
			if (elements.totalPages) {
				elements.totalPages.textContent = state.totalPages + ' pages';
			}
			
			createPageShells();
			setupObserver();
			// Render page 1 (and 2) immediately without waiting for IntersectionObserver callback
			const firstPages = elements.container ? elements.container.querySelectorAll('.pdfjs-page') : [];
			for (let idx = 0; idx < Math.min(2, firstPages.length); idx++) {
				firstPages[idx].dataset.visible = 'true';
				renderPage(idx + 1, true);
			}
			renderVisiblePages(true);
			console.log('PDF viewer ready');
			
		} catch (error) {
			console.error('PDF load error:', error);
			showError('Failed to load PDF: ' + error.message);
		}
	}
	
	// Event listeners
	if (elements.zoomIn) {
		elements.zoomIn.addEventListener('click', () => {
			state.zoom = Math.min(state.zoom + 0.2, 3);
			scheduleZoomRender();
		});
	}
	
	if (elements.zoomOut) {
		elements.zoomOut.addEventListener('click', () => {
			state.zoom = Math.max(state.zoom - 0.2, 0.5);
			scheduleZoomRender();
		});
	}
	
	if (elements.zoomSelect) {
		elements.zoomSelect.addEventListener('change', e => {
			state.zoom = parseInt(e.target.value) / 100;
			scheduleZoomRender();
		});
	}
	
	if (elements.fullscreenBtn) {
		elements.fullscreenBtn.addEventListener('click', () => {
			const viewer = document.querySelector('.pdfjs-viewer-container');
			if (viewer) {
				viewer.classList.toggle('fullscreen');
			}
		});
	}
	
	// Keyboard shortcuts
	document.addEventListener('keydown', e => {
		const key = (e.key || '').toLowerCase();
		const ctrlOrCmd = e.ctrlKey || e.metaKey;

		if (ctrlOrCmd && (key === 'p' || key === 's' || key === 'c' || key === 'x' || key === 'u')) {
			e.preventDefault();
			e.stopPropagation();
			return false;
		}

		if (!state.pdfDocument) return;

		if (e.key === 'ArrowUp') {
			window.scrollBy({ top: -150, behavior: 'smooth' });
		} else if (e.key === 'ArrowDown') {
			window.scrollBy({ top: 150, behavior: 'smooth' });
		}
	});

	window.addEventListener('resize', function() {
		buildWatermarkGrid();
		renderVisiblePages(true);
	});
	
	// Initialize
	function init() {
		console.log('Initialization check - PDF.js ready?', typeof pdfjsLib !== 'undefined');
		
		if (typeof pdfjsLib === 'undefined') {
			console.log('Waiting for PDF.js library...');
			setTimeout(init, 50);
			return;
		}
		
		console.log('Loading PDF...');
		buildWatermarkGrid();
		loadPDF();
	}
	
	// Start
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => {
			setTimeout(init, 50);
		});
	} else {
		setTimeout(init, 50);
	}
})();
</script>
