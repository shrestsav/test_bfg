<?php
/*
This is used to show sample data for webhook.
*/

	echo json_encode([[
	  "eventType" => "CampaignUnsubscribe",
	  "SubscriberId" => 123,
	  "CampaignId" => 123,
	  "EmailAddress" => "the@emailaddress.com",
	  "AccountMasterId" => 123
	]]);
?>