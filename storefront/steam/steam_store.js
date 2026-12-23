/**
 * Scripts of the store's account pages (login, join, cart, checkout, wallet).
 * Plain old JavaScript: works in the browsers of 2009 as well as today's.
 * STORE_BASE is set by the page.
 */
function $id( id ) { return document.getElementById( id ); }
function Show( id, on ) { var e = $id( id ); if ( e ) e.style.display = on ? '' : 'none'; }
function SetText( id, text ) { var e = $id( id ); if ( e ) { while ( e.firstChild ) e.removeChild( e.firstChild ); e.appendChild( document.createTextNode( text ) ); } }
function Html( text ) { return String( text ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' ); }
function Val( id ) { var e = $id( id ); return e ? e.value : ''; }

function StoreRequest( path, params, callback )
{
	var xhr = window.XMLHttpRequest ? new XMLHttpRequest() : new ActiveXObject( 'Microsoft.XMLHTTP' );
	var body = [];
	for ( var key in params )
		if ( params.hasOwnProperty( key ) )
			body.push( encodeURIComponent( key ) + '=' + encodeURIComponent( params[key] ) );
	xhr.open( 'POST', STORE_BASE + '/' + path, true );
	xhr.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8' );
	xhr.onreadystatechange = function()
	{
		if ( xhr.readyState != 4 )
			return;
		var result = null;
		// our own server's answer; JSON.parse where the browser has it
		try { result = window.JSON ? JSON.parse( xhr.responseText ) : eval( '(' + xhr.responseText + ')' ); } catch ( e ) {}
		if ( result && result.login )
			window.location = STORE_BASE + '/login/?redir=' + encodeURIComponent( window.location.pathname.substr( window.location.pathname.indexOf( STORE_BASE ) == 0 ? STORE_BASE.length + 1 : 1 ) );
		callback( result || { success: false, message: 'There was a problem communicating with the store. Please try again.' } );
	};
	xhr.send( body.join( '&' ) );
}

function FormValues( name )
{
	var form = document.forms[name], out = {};
	for ( var i = 0; form && i < form.elements.length; i++ )
	{
		var e = form.elements[i];
		if ( e.name && ( e.type != 'checkbox' || e.checked ) )
			out[e.name] = e.value;
	}
	return out;
}

function ShowError( html )
{
	var e = $id( 'error_display' );
	e.innerHTML = html;
	e.style.display = html ? 'block' : 'none';
	if ( html && e.scrollIntoView )
		e.scrollIntoView( false );
}

// ---------------------------------------------------------------- cart, wallet

function removeFromCart( gid )
{
	$id( 'line_item_to_remove_gid' ).value = gid;
	document.forms['remove_line_item'].submit();
}

function submitAddFunds( amount )
{
	$id( 'input_amount' ).value = amount;
	$id( 'form_addfunds' ).submit();
}

function ValidateWalletCode()
{
	ShowError( '' );
	StoreRequest( 'account/validatewalletcode/', { wallet_code: Val( 'wallet_code' ) }, function( r )
	{
		if ( !r.success )
			return ShowError( r.message );
		SetText( 'code_amount', r.amount );
		Show( 'wallet_code_form', false );
		Show( 'redeem_amount_form', true );
	} );
}

function RedeemWalletCode()
{
	Show( 'redeem_btn', false );
	StoreRequest( 'account/confirmredeemwalletcode/', { wallet_code: Val( 'wallet_code' ) }, function( r )
	{
		Show( 'redeem_btn', true );
		if ( !r.success )
			return ShowError( r.message );
		SetText( 'receipt_confirmation_amount_message', r.amount + ' has been added to your Steam Wallet.' );
		SetText( 'wallet_current_balance', r.balance );
		Show( 'redeem_amount_form', false );
		Show( 'redeem_wallet_code_upsell_text', false );
		Show( 'receipt_form', true );
	} );
}

function TabSelect( tab, page )
{
	var pages = [ 'licenses', 'store_transactions' ];
	for ( var i = 0; i < pages.length; i++ )
	{
		Show( pages[i], pages[i] == page );
		$id( pages[i] + '_tab' ).className = 'youraccount_tab' + ( pages[i] == page ? ' active' : '' );
	}
}

// ------------------------------------------------------------------------- RSA
// Numbers are arrays of 14-bit digits, lowest first.

var RSA = {
	fromHex: function( hex )
	{
		var out = [], bits = 0, acc = 0;
		for ( var i = hex.length - 1; i >= 0; i-- )
		{
			acc |= parseInt( hex.charAt( i ), 16 ) << bits;
			bits += 4;
			if ( bits >= 14 ) { out.push( acc & 16383 ); acc >>= 14; bits -= 14; }
		}
		out.push( acc );
		while ( out.length > 1 && out[out.length - 1] == 0 ) out.pop();
		return out;
	},
	toHex: function( n )
	{
		var hex = '', bits = 0, acc = 0;
		for ( var i = 0; i < n.length; i++ )
		{
			acc |= n[i] << bits;
			bits += 14;
			while ( bits >= 4 ) { hex = ( acc & 15 ).toString( 16 ) + hex; acc >>= 4; bits -= 4; }
		}
		return ( acc ? acc.toString( 16 ) : '' ) + hex;
	},
	compare: function( a, b, shift )	// a against b << shift digits
	{
		var top = Math.max( a.length, b.length + shift );
		for ( var i = top - 1; i >= 0; i-- )
		{
			var x = a[i] || 0, y = i >= shift ? b[i - shift] || 0 : 0;
			if ( x != y ) return x < y ? -1 : 1;
		}
		return 0;
	},
	mulMod: function( a, b, n )
	{
		var r = [], i, j, carry;
		for ( i = 0; i < a.length + b.length + 1; i++ ) r[i] = 0;
		for ( i = 0; i < a.length; i++ )
		{
			carry = 0;
			for ( j = 0; j < b.length || carry; j++ )
			{
				var t = r[i + j] + a[i] * ( b[j] || 0 ) + carry;
				r[i + j] = t & 16383;
				carry = t >> 14;
			}
		}
		// long division; the first digits of n give an estimate that is never too big
		var lead = n[n.length - 1] * 16384 + n[n.length - 2] + 1;
		for ( var shift = r.length - n.length; shift >= 0; shift-- )
		{
			while ( RSA.compare( r, n, shift ) >= 0 )
			{
				var k = shift + n.length;
				var q = Math.floor( ( ( r[k] || 0 ) * 268435456 + ( r[k - 1] || 0 ) * 16384 + ( r[k - 2] || 0 ) ) / lead ) || 1;
				q = Math.min( q, 16383 );
				carry = 0;
				for ( j = 0; j < n.length || carry; j++ )
				{
					var d = ( r[shift + j] || 0 ) - q * ( n[j] || 0 ) + carry;
					r[shift + j] = d & 16383;
					carry = d >> 14;
				}
			}
		}
		while ( r.length > 1 && r[r.length - 1] == 0 ) r.pop();
		return r;
	},
	/** PKCS#1 v1.5 with the exponent 65537, or null when the text is too long for the key. */
	encrypt: function( text, modulus )
	{
		var size = Math.ceil( modulus.length / 2 ), hex = '', i;
		text = unescape( encodeURIComponent( text ) );
		if ( text.length > size - 11 ) return null;
		for ( i = 0; i < text.length; i++ ) hex += ( '0' + text.charCodeAt( i ).toString( 16 ) ).slice( -2 );
		var pad = '', bytes = [];
		if ( window.crypto && window.crypto.getRandomValues && window.Uint8Array ) window.crypto.getRandomValues( bytes = new Uint8Array( size ) );
		for ( i = 0; i < size - 3 - text.length; i++ )
			pad += ( '0' + ( ( bytes[i] || Math.floor( Math.random() * 255 ) + 1 ) ).toString( 16 ) ).slice( -2 );
		var n = RSA.fromHex( modulus ), m = RSA.fromHex( '02' + pad + '00' + hex ), c = m;
		for ( i = 0; i < 16; i++ ) c = RSA.mulMod( c, c, n );
		return RSA.toHex( RSA.mulMod( c, m, n ) );
	}
};

/** The password as it is sent: encrypted when the server has a key. */
function EncryptPassword( password, callback )
{
	StoreRequest( 'login/getrsakey/', {}, function( key )
	{
		var c = key.success ? RSA.encrypt( password, key.publickey_mod ) : null;
		callback( c ? 'rsa:' + c : password );
	} );
}

// --------------------------------------------------------------- login and join

function UpdateCaptcha( gid )
{
	$id( 'captchagid' ).value = gid;
	$id( 'captchaImg' ).src = STORE_BASE + '/public/captcha.php?gid=' + gid;
	$id( 'captcha_text' ).value = '';
	Show( 'captcha_entry', true );
}

function RefreshCaptcha()
{
	StoreRequest( 'join/refreshcaptcha/', {}, function( r ) { if ( r.gid ) UpdateCaptcha( r.gid ); } );
}

var g_bLoginInFlight = false;

function DoLogin()
{
	var form = document.forms['logon'];
	if ( g_bLoginInFlight || !form.elements['username'].value || !form.elements['password'].value )
		return;
	g_bLoginInFlight = true;
	Show( 'login_btn_signin', false );
	Show( 'login_btn_wait', true );
	EncryptPassword( form.elements['password'].value, function( password )
	{
		StoreRequest( 'login/dologin/', { username: form.elements['username'].value, password: password, captchagid: Val( 'captchagid' ), captcha_text: Val( 'captcha_text' ),
			remember_login: $id( 'remember_login' ).checked }, function( r )
		{
			if ( r.login_complete )
			{
				window.location = STORE_BASE + '/' + form.elements['redir'].value;
				return;
			}
			g_bLoginInFlight = false;
			Show( 'login_btn_signin', true );
			Show( 'login_btn_wait', false );
			if ( r.captcha_needed )
				UpdateCaptcha( r.captcha_gid );
			ShowError( r.message );
		} );
	} );
}

function UpdateAccountName( value )
{
	$id( 'accountname' ).value = value;
	CheckAccountNameAvailability();
}

function CheckAccountNameAvailability()
{
	StoreRequest( 'join/checkavail/', { accountname: Val( 'accountname' ) }, function( r )
	{
		var span = $id( 'accountname_availability' );
		SetText( 'accountname_availability', r.bAvailable ? 'Available!' : 'Not available!' );
		span.style.color = r.bAvailable ? '#6C8942' : '#FF7B00';
		span.style.display = '';
		var names = r.rgSuggestions || [];
		for ( var i = 0; i < 3; i++ )
		{
			$id( 'suggested_name_' + ( i + 1 ) ).value = names[i] || '';
			SetText( 'suggested_name_' + ( i + 1 ), names[i] || '' );
		}
		Show( 'form_row_choose_suggested_name', names.length > 0 );
	} );
}

function CheckPasswordStrength()
{
	var pass = Val( 'password' );
	var kinds = ( /[a-z]/.test( pass ) ? 1 : 0 ) + ( /[A-Z]/.test( pass ) ? 1 : 0 ) + ( /[0-9]/.test( pass ) ? 1 : 0 ) + ( /[^A-Za-z0-9]/.test( pass ) ? 1 : 0 );
	var strong = pass.length >= 7 && kinds >= 3, weak = pass.length < 7 || kinds < 2;
	SetText( 'password_strength_text', 'Password strength: ' + ( strong ? 'Strong' : ( weak ? 'Weak' : 'Alright' ) ) );
	$id( 'password_strength_text' ).style.color = strong ? '#6C8942' : '#990000';
}

function CreateAccount()
{
	var errors = [];
	if ( !/^[A-Za-z0-9_]{3,64}$/.test( Val( 'accountname' ) ) )
		errors.push( 'Please enter an account name that is at least 3 characters long and uses only a-z, A-Z, 0-9 or _ characters.' );
	if ( Val( 'password' ).length < 5 )
		errors.push( 'Please enter a password that is at least 5 characters long.' );
	else if ( Val( 'password' ) != Val( 'reenter_password' ) )
		errors.push( 'Please enter the same password in both password fields.' );
	if ( !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test( Val( 'email' ) ) )
		errors.push( 'Please enter a valid email address.' );
	else if ( Val( 'email' ) != Val( 'reenter_email' ) )
		errors.push( 'Please enter the same address in both email address fields.' );
	if ( !Val( 'challenge_question' ) )
		errors.push( 'Please select the challenge question you wish to use.' );
	if ( !Val( 'secret_answer' ) )
		errors.push( 'Please enter a secret answer for your challenge question.' );
	if ( !Val( 'captcha_text' ) )
		errors.push( 'Please verify your humanity by re-entering the characters below.' );
	if ( !$id( 'i_agree_check' ).checked )
		errors.push( 'You must agree to the Steam Subscriber Agreement to continue.' );
	if ( errors.length )
		return ShowError( errors.slice( 0, 3 ).join( '<br>' ) );
	ShowError( '' );
	StoreRequest( 'join/checkemailavail/', { email: Val( 'email' ) }, function( r )
	{
		if ( r.bAvailable === false )
		{
			Show( 'cart_area', false );
			$id( 'email_used_area' ).style.display = 'block';
		}
		else
			ReallyCreateAccount();
	} );
}

function ReallyCreateAccount()
{
	Show( 'join_btn', false );
	Show( 'join_btn_wait', true );
	EncryptPassword( Val( 'password' ), function( password )
	{
		StoreRequest( 'join/createaccount/', { accountname: Val( 'accountname' ), password: password, email: Val( 'email' ), challenge_question: Val( 'challenge_question' ),
			secret_answer: Val( 'secret_answer' ), captchagid: Val( 'captchagid' ), captcha_text: Val( 'captcha_text' ), i_agree: '1' }, function( r )
		{
			if ( r.bSuccess )
			{
				window.location = STORE_BASE + '/' + g_strRedir;
				return;
			}
			Show( 'join_btn', true );
			Show( 'join_btn_wait', false );
			Show( 'cart_area', true );
			$id( 'email_used_area' ).style.display = 'none';
			if ( r.gid )
				UpdateCaptcha( r.gid );
			ShowError( Html( r.message ) );
		} );
	} );
}

// -------------------------------------------------------------------- checkout

var g_Order = null;

function SetTabEnabled( tab )
{
	var tabs = [ 'gift_info', 'payment_info', 'review' ];
	for ( var i = 0; i < tabs.length; i++ )
	{
		var on = tabs[i] == tab, parts = { '': 'cart_tab_', '_left': 'cart_tab_left_', '_right': 'cart_tab_right_' };
		Show( tabs[i] + '_tab', on );
		for ( var part in parts )
		{
			var e = $id( tabs[i] + '_tab_select' + part );
			if ( e )
				e.className = parts[part] + ( on ? 'on' : 'off' );
		}
	}
	ShowError( '' );
	window.scrollTo( 0, 0 );
}

function UpdatePaymentInfoForm()
{
	var method = Val( 'payment_method' ), card = method != 'paypal' && method != 'steamaccount' && method != 'none';
	var fields = [ 'card_number', 'expiration_month', 'expiration_year', 'security_code' ];
	for ( var i = 0; i < fields.length; i++ )
	{
		var e = $id( fields[i] + '_dselect_container' ) || $id( fields[i] );
		e.style.visibility = card ? 'visible' : 'hidden';
	}
	var labels = document.getElementsByTagName( 'label' );
	for ( i = 0; i < labels.length; i++ )
	{
		var target = labels[i].htmlFor;
		if ( target == 'card_number' || target == 'expiration_month' || target == 'security_code' )
			labels[i].style.visibility = card ? 'visible' : 'hidden';
	}
	$id( 'what_is_this' ).style.visibility = card ? 'visible' : 'hidden';
	Show( 'test_card_note', card );
}

function UpdateStateSelectState()
{
	var us = Val( 'billing_country' ) == 'US';
	Show( 'state_select', us );
	Show( 'state_text', !us );
}

function SubmitGiftInfoForm()
{
	if ( !Val( 'giftee_name' ) || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test( Val( 'giftee_email' ) ) )
		return ShowError( "Please enter the name and a valid email address of the person the gift is for." );
	SetTabEnabled( 'payment_info' );
}

function SubmitPaymentInfoForm()
{
	var params = FormValues( 'payment_info_form' ), gift = FormValues( 'gift_info_form' );
	for ( var key in gift )
		params[key] = gift[key];
	Show( 'submit_payment_info_btn', false );
	Show( 'submit_payment_info_btn_in_progress', true );
	StoreRequest( 'checkout/inittransaction/', params, function( r )
	{
		Show( 'submit_payment_info_btn', true );
		Show( 'submit_payment_info_btn_in_progress', false );
		if ( !r.success )
			return ShowError( r.message );
		ShowReview( r.order );
	} );
}

function ShowReview( order )
{
	g_Order = order;
	var html = '';
	for ( var i = 0; i < order.items.length; i++ )
	{
		var item = order.items[i];
		html += '<div class="checkout_review_cart_item ' + ( i % 2 ? 'odd' : 'even' ) + '"><div class="checkout_review_item_price">'
			+ ( item.original ? '<span class="checkout_review_item_original"><strike>' + Html( item.original ) + '</strike></span> ' : '' ) + '<span class="price">' + Html( item.price ) + '</span></div>'
			+ '<div class="checkout_review_item_img">' + ( item.img ? '<img src="' + Html( item.img ) + '" width="120" height="45" border="0">' : '' ) + '</div>'
			+ '<div class="checkout_review_item_desc">' + Html( item.title ) + '</div></div>';
	}
	$id( 'checkout_review_cart_area' ).innerHTML = html;
	SetText( 'review_subtotal_value', order.subtotal );
	SetText( 'review_taxes_value', order.tax );
	SetText( 'review_total_value', order.total );
	SetText( 'review_payment', order.method );
	SetText( 'review_gift', order.gift ? 'Gift for ' + order.gift : 'None, this purchase is for your own account.' );
	$id( 'review_address_body' ).innerHTML = order.address;		// escaped by the server
	SetText( 'review_phone_body', order.phone );
	SetText( 'review_account_body', g_strAccountName );
	Show( 'purchase_bottom_note_paypalgc', order.paypal );
	SetTabEnabled( 'review' );
}

function FinalizeTransaction( approved )
{
	if ( !approved && !$id( 'accept_ssa' ).checked )
		return ShowError( 'You must agree to the terms of the Steam Subscriber Agreement to complete this transaction.' );
	Show( 'purchase_button_bottom', false );
	Show( 'purchase_button_inprogress_bottom', true );
	StoreRequest( 'checkout/finalizetransaction/', { transid: g_Order.id, accept_ssa: '1', approved: approved ? '1' : '0' }, function( r )
	{
		if ( r.paypal )
		{
			window.location = r.paypal;
			return;
		}
		Show( 'purchase_button_bottom', true );
		Show( 'purchase_button_inprogress_bottom', false );
		if ( !r.success )
			return ShowError( r.message );
		ShowReceipt( r.order );
	} );
}

function ShowReceipt( order )
{
	var names = [];
	for ( var i = 0; i < order.items.length; i++ )
		names.push( order.items[i].title );
	SetText( 'receipt_text', order.wallet ? 'The funds are available for use immediately.' : ( order.gift ? 'Your gift has been sent to ' + order.gift + '. It can be redeemed in Steam.'
		: 'Your games are in your Steam account now. Open Steam to install and play them.' ) );
	SetText( 'receipt_accountname', g_strAccountName );
	SetText( 'receipt_items', names.join( ', ' ) );
	SetText( 'receipt_method', order.method );
	SetText( 'receipt_total_price', order.total );
	SetText( 'receipt_confirmation_code', order.code );
	Show( 'checkout_pipeline', false );
	Show( 'receipt_pipeline', true );
	Show( 'cart_area', false );
	$id( 'receipt_area' ).style.display = 'block';
	Show( 'col_right_payment_info', false );
	Show( 'col_right_receipt', true );
	Show( 'cart_status_row', false );
	SetText( 'cart_item_count_value', '0' );
	Show( 'store_header_cart_btn', false );
	window.scrollTo( 0, 0 );
}

function InitCheckout()
{
	UpdatePaymentInfoForm();
	UpdateStateSelectState();
	if ( !g_ReturnedOrder )
		return;
	// back from PayPal
	if ( g_ReturnedOrder.status == 'completed' )
		return ShowReceipt( g_ReturnedOrder );
	ShowReview( g_ReturnedOrder );
	if ( g_strReturned == 'success' )
		FinalizeTransaction( true );
	else
	{
		SetTabEnabled( 'payment_info' );
		ShowError( 'The PayPal payment was cancelled. Please select a payment method.' );
	}
}
