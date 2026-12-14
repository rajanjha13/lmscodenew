<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$profile_prefix = ($this->session->userdata('role') == 1) ? 'admin' : 'teacher';
$mock_url = base_url($profile_prefix.'/test-results/mock');
$practice_url = base_url($profile_prefix.'/test-results/practice');
$paperList = ($active_tab === 'practice') ? $paperListPractice : $paperListMock;
?>
<section class="edu_admin_content nex-test-results-page">
	<style>
		.nex-test-results-page .nex-tr-hero {
			background: linear-gradient(135deg, #1a237e 0%, #3949ab 45%, #5c6bc0 100%);
			color: #fff;
			border-radius: 16px;
			padding: 22px 24px;
			margin-bottom: 22px;
			box-shadow: 0 12px 28px rgba(26, 35, 126, 0.18);
		}
		.nex-test-results-page .nex-tr-hero h2 { margin: 0 0 8px; font-size: 1.35rem; font-weight: 700; color: #fff; }
		.nex-test-results-page .nex-tr-hero p { margin: 0; opacity: 0.92; font-size: 0.95rem; max-width: 720px; line-height: 1.5; }
		.nex-test-results-page .nex-tr-tabs a {
			display: inline-block; margin-right: 10px; margin-bottom: 8px;
			padding: 8px 20px; border-radius: 999px; font-weight: 600;
			border: 2px solid #c5cae9; background: #fff; color: #3949ab;
			text-decoration: none;
		}
		.nex-test-results-page .nex-tr-tabs a.active {
			background: #3949ab; color: #fff; border-color: #3949ab;
		}
	</style>
	<div class="edu_admin_right sectionHolder">
		<div class="nex-tr-hero">
			<h2>Test results &amp; analysis</h2>
			<p>Review submissions for mock tests and practice quizzes. Pick a tab — filters and exports behave the same as before.</p>
			<div class="nex-tr-tabs mt-3">
				<a href="<?php echo html_escape($mock_url); ?>" class="<?php echo ($active_tab !== 'practice') ? 'active' : ''; ?>">Mock tests</a>
				<a href="<?php echo html_escape($practice_url); ?>" class="<?php echo ($active_tab === 'practice') ? 'active' : ''; ?>">Practice tests</a>
			</div>
		</div>

		<?php
			$__nex_embed = true;
			if ($active_tab === 'practice') {
				$this->load->view('admin/practice_result');
			} else {
				$this->load->view('admin/mock_result');
			}
			unset($__nex_embed);
		?>
	</div>
</section>
