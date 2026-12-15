<?php
// Show recently imported ticket failures on Support Tickets page
// https://whmcs.community/topic/296515-hook-to-show-recent-imported-ticket-failures-on-support-tickets-page/
// version 1.9

use WHMCS\Database\Capsule;

add_hook('AdminSupportTicketPagePreTickets', 1, function($vars) {

	if (!empty($_POST) || !empty($_GET)) return; // don't show when data is submitted to the page

	$output = "<!-- HOOK: RECENT TICKET IMPORT FAILURES -->
		<div id='recently-blocked' class='d-none'><hr /><h2>Recently Blocked Messages &nbsp; <small><i class='far fa-eye'></i> <a href='systemmailimportlog.php' target='_blank' rel='noopener noreferrer'>SEE ALL</a></small></h2>
		<table id='recently-blocked-tbl' class='datatable' style='width:100%'><thead>
		<tr><th>Date</th><th>Name/Email</th><th>Subject</th><th>Reason</th><th></th></tr>
		</thead><tbody>";

	foreach (Capsule::table('tblticketmaillog')
		->where('status', 'not like', '%successful%')
		->where('email', 'not like', 'mailer-daemon%')
		->orderBy('id', 'desc')
		->limit(30)
		->get() as $msg) {

		/* Vars */
		$name = htmlspecialchars((string) $msg->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$email = htmlspecialchars((string) $msg->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

		if ($msg->name !== $msg->email) {
			$name .= " &lt;" . $email . "&gt;";
		}

		$date = new DateTime($msg->date);

		$subject = htmlspecialchars((string) $msg->subject, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$status = htmlspecialchars((string) $msg->status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$date = htmlspecialchars($date->format('Y-m-d H:i:s'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

		$abs_admin_url = rtrim((string) $GLOBALS['CONFIG']['SystemURL'], '/') . '/' . trim((string) $GLOBALS['customadminpath'], '/');
		$record_url = htmlspecialchars(
			$abs_admin_url . '/logs/system-mail-import-log/record/' . (int) $msg->id,
			ENT_QUOTES | ENT_SUBSTITUTE,
			'UTF-8'
		);

		$output .= "
		<tr>
			<td>$date</td>
			<td>$name</td>
			<td>$subject</td>
			<td>$status</td>
			<td>
				<a href='$record_url' class='open-modal' data-modal-title='Viewing Email Message Log Entry'>
					<span class='btn btn-default'>View</span>
				</a>
			</td>
		</tr>";
	}

	return "$output</tbody></table><br /></div>
	<script>
        jQuery(document).ready(function($){ 
			// Move to bottom of page
			var puthere = jQuery('#frmRecordsFound').parent('div');
			if (puthere.length > 0){
				$('#recently-blocked').appendTo(puthere).removeClass('d-none');
			}
			// Activate dataTables
			$('#recently-blocked-tbl').DataTable({
				'order': [[0, 'desc']],
				'paging': true,
				'pageLength': 5,
				'lengthMenu': [5, 10, 25, 50],
				'ordering': true,
				'searching': true,
				'columnDefs': [
					{ 'orderable': false, 'targets': 4 } // Disables sorting on the empty 5th action column
				]
			});
        });

    </script><!-- END HOOK: RECENT TICKET IMPORT FAILURES -->";

});