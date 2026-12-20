<?php
/**
 * Body of the small PC lists the café pages embed in an <iframe>:
 * locationDetails shows a location's PCs (area=cafe/locationPCs) and the
 * missing-certificate page once listed the PCs without one
 * (area=cafe/PCsmissingCerts).
 *
 * Neither area ever had a script, so cafe/index.php fell back to the café home
 * page -- or, logged in, redirected to My Café -- and the frame showed a whole
 * second copy of the site squeezed into a 315x250 box. These are bare
 * documents: no site header, no footer, and no redirect when the session has
 * gone, because a redirect would load the full login page inside the frame.
 */

/**
 * Wrap a fragment in a minimal document that uses the café stylesheets.
 */
function cafe_pc_frame_document( $body )
{
	return '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">' . "\n"
		. "<html>\n<head>\n"
		. '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . "\n"
		. '<link rel="stylesheet" type="text/css" href="includes/css/steampowered.css">' . "\n"
		. '<link rel="stylesheet" type="text/css" href="includes/css/cafePilot_c3.css">' . "\n"
		. '<link rel="stylesheet" type="text/css" href="includes/css/styles_cafe.css">' . "\n"
		// The frame sits on the dark page background; keep it from flashing white.
		. '<style type="text/css">body { margin: 0; background: #282b1d; }</style>' . "\n"
		. "</head>\n<body>\n" . $body . "\n</body>\n</html>";
}

/**
 * PCs of one location, optionally only those still without a certificate.
 *
 * @param object $user          the CafeUser for this request
 * @param string $loc           location (account) id; defaults to the user's own
 * @param bool   $missing_only  list only PCs with no certificate installed
 */
function cafe_pc_frame( $user, $loc, $missing_only )
{
	if ( !$user->bAuthenticated )
	{
		return cafe_pc_frame_document(
			'<p class="textTight">Your session has ended. '
			. '<a href="index.php?area=cafe/cafeLogin" target="_top">Log in again</a> to see this list.</p>'
		);
	}

	if ( (string)$loc === "" )
	{
		$loc = $user->nAccountId;
	}

	$c3  = new C3_Wrapper();
	$all = $c3->GetAllPCs( $user->sAccountId, $user->sPassword, $loc );
	$pcs = array();
	if ( is_object( $all ) && isset( $all->diffgram->dsDevice ) )
	{
		foreach ( $all->diffgram->dsDevice as $pc )
		{
			if ( isset( $pc->Enabled ) && $pc->Enabled != "True" )
			{
				continue;
			}
			if ( $missing_only && isset( $pc->publicKey ) && $pc->publicKey == "True" )
			{
				continue;
			}
			$pcs[] = $pc;
		}
	}

	if ( !$pcs )
	{
		return cafe_pc_frame_document(
			'<p class="textTight">' . ( $missing_only
				? 'Every PC at this location has a certificate.'
				: 'There are no computers associated with this location yet.' ) . '</p>'
		);
	}

	$rows = "";
	foreach ( $pcs as $pc )
	{
		$name = htmlspecialchars( (string)( $pc->deviceName ?? '' ) );
		$ip   = htmlspecialchars( (string)( $pc->IPAddress ?? '' ) );
		$cert = ( isset( $pc->publicKey ) && $pc->publicKey == "True" )
			? 'Yes'
			: '<a href="index.php?area=cafe/existingPC&edit=' . urlencode( (string)( $pc->vttPCID ?? '' ) )
				. '&loc=' . urlencode( (string)$loc ) . '" target="_top">Install</a>';
		$rows .= '<tr><td class="textTight_NoMargin">' . ( $name !== '' ? $name : '&nbsp;' ) . '</td>'
			. '<td class="textTight_NoMargin">' . ( $ip !== '' ? $ip : '&nbsp;' ) . '</td>'
			. '<td class="textTight_NoMargin" align="center">' . $cert . '</td></tr>' . "\n";
	}

	return cafe_pc_frame_document(
		'<table width="100%" border="0" cellpadding="1" cellspacing="0">' . "\n"
		. '<tr><th align="left" class="textTight_NoMargin">PC Name</th>'
		. '<th align="left" class="textTight_NoMargin">IP Address</th>'
		. '<th class="textTight_NoMargin">Certificate</th></tr>' . "\n"
		. $rows . '</table>'
	);
}
