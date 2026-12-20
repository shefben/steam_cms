// ----------------------------------------------------------------------
// Javascript form validation routines.
//
// Simple routines to quickly pick up obvious typos.
// All validation routines return true if executed by an older browser:
// in this case validation must be left to the server.
//
// Update Aug 2004: have tested that IE 5.0 and IE 5.5 both support DOM model
// sufficiently well, so innerHTML option removed (redundant).
//
// Update Jun 2005: discovered that reason IE wasn't setting focus was
// due to an IE timing bug. Added 0.1 sec delay to fix.
//
// Update Oct 2005: minor tidy-up: unused parameter removed
// ----------------------------------------------------------------------

var nbsp = 160;    // non-breaking space char
var node_text = 3; // DOM text node-type
var emptyString = /^\s*$/
var glb_vfld;      // retain vfld for timer thread

// -----------------------------------------
//                  trim
// Trim leading/trailing whitespace off string
// -----------------------------------------

function trim(str)
{
  return str.replace(/^\s+|\s+$/g, '')
};


// -----------------------------------------
//                  setfocus
// Delayed focus setting to get around IE bug
// -----------------------------------------

function setFocusDelayed()
{
  glb_vfld.focus()
}

function setfocus(vfld)
{
  // save vfld in global variable so value retained when routine exits
  glb_vfld = vfld;
  setTimeout( 'setFocusDelayed()', 100 );
}


// -----------------------------------------
//                  msg
// Display warn/error message in HTML element
// commonCheck routine must have previously been called
// -----------------------------------------

function msg(fld,     // id of element to display message in
             msgtype, // class to give element ("warn" or "error")
             message) // string to display
{
  // setting an empty string can give problems if later set to a 
  // non-empty string, so ensure a space present. (For Mozilla and Opera one could 
  // simply use a space, but IE demands something more, like a non-breaking space.)
  var dispmessage;
  if (emptyString.test(message)) 
    dispmessage = String.fromCharCode(nbsp);    
  else  
    dispmessage = message;

  var elem = document.getElementById(fld);
  elem.firstChild.nodeValue = dispmessage; 
  if (msgtype == "warn" || msgtype == "error"){
  	document.getElementById(fld).style.color = '#824431';
	} else if (msgtype == "display"){
		document.getElementById(fld).style.color = '#5b6f4d';
	}
 
  //elem.className = msgtype;   // set the CSS class to adjust appearance of message
};

// -----------------------------------------
//            commonCheck
// Common code for all validation routines to:
// (a) check for older / less-equipped browsers
// (b) check if empty fields are required
// Returns true (validation passed), 
//         false (validation failed) or 
//         proceed (don't know yet)
// -----------------------------------------

var proceed = 2;  

function commonCheck    (vfld,   // element to be validated
                         ifld,   // id of element to receive info/error msg
                         reqd)   // true if required
{
  if (!document.getElementById) 
    return true;  // not available on this browser - leave validation to the server
  var elem = document.getElementById(ifld);
  if (!elem.firstChild)
    return true;  // not available on this browser 
  if (elem.firstChild.nodeType != node_text)
    return true;  // ifld is wrong type of node  

  if (emptyString.test(vfld.value)) {
    if (reqd) {
      msg (ifld, "error", "ERROR: required");  
      //setfocus(vfld);
      return false;
    }
    else {
      //msg (ifld, "warn", "");   // OK
      return true;  
    }
  }
  return proceed;
}

// -----------------------------------------
//            validatePresent
// Validate if something has been entered
// Returns true if so 
// -----------------------------------------

function validatePresent(vfld,   // element to be validated
                         ifld )  // id of element to receive info/error msg
{
  var stat = commonCheck (vfld, ifld, true);
  if (stat != proceed) return stat;

  msg (ifld, "display", "Required");  
  return true;
};

// -----------------------------------------
//               validateEmail
// Validate if e-mail address
// Returns true if so (and also if could not be executed because of old browser)
// -----------------------------------------

function validateEmail  (vfld,   // element to be validated
                         ifld,   // id of element to receive info/error msg
                         reqd)   // true if required
{
  var stat = commonCheck (vfld, ifld, reqd);
  if (stat != proceed) return stat;
	
  var tfld = trim(vfld.value);  // value of field with whitespace trimmed off
  var str = tfld;
  var email = /^[^@]+@[^@.]+\.[^@]*\w\w$/;
  
  var at="@";
	var dot=".";
	var lat=str.indexOf(at);
	var lstr=str.length;
	var ldot=str.indexOf(dot);
		
		if (str.indexOf(at)==-1){
		   msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		   return false;
		}

		if (str.indexOf(at)==-1 || str.indexOf(at)==0 || str.indexOf(at)==lstr){
		   msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		   return false;
		}

		if (str.indexOf(dot)==-1 || str.indexOf(dot)==0 || str.indexOf(dot)==lstr){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		}

		 if (str.indexOf(at,(lat+1))!=-1){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }

		 if (str.substring(lat-1,lat)==dot || str.substring(lat+1,lat+2)==dot){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }

		 if (str.indexOf(dot,(lat+2))==-1){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }
		
		 if (str.indexOf(" ")!=-1){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }
		 
	if (!email.test(tfld)) {
    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    //setfocus(vfld);
    return false;
  }

  var email2 = /^[A-Za-z][\w.-]+@\w[\w.-]+\.[\w.-]*[A-Za-z][A-Za-z]$/
  if (!email2.test(tfld)) 
    msg (ifld, "warn", "Unusual e-mail address - check if correct.");
  else
    msg (ifld, "display", "Required");
  return true;
};

function validateEmail2  (vfld,   // element to be validated
                         ifld,   // id of element to receive info/error msg
                         reqd,	// true if required
                         vfld2)   // true if required
{
  var stat = commonCheck (vfld, ifld, reqd);
  if (stat != proceed) return stat;
	
  var tfld = trim(vfld.value);  // value of field with whitespace trimmed off
  var tfld2 = trim (document.getElementById(vfld2).value); // value of field with whitespace trimmed off
	
	//check to make sure both e-mail fields match
	if (tfld != tfld2){
				msg (ifld, "error", "ERROR: E-mail addresses do not match.");
    		//setfocus(vfld);
		   	return false;
		}
  
  var str = tfld;
  var email = /^[^@]+@[^@.]+\.[^@]*\w\w$/;
  
  var at="@";
	var dot=".";
	var lat=str.indexOf(at);
	var lstr=str.length;
	var ldot=str.indexOf(dot);
		
		if (str.indexOf(at)==-1){
		   msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		   return false;
		}

		if (str.indexOf(at)==-1 || str.indexOf(at)==0 || str.indexOf(at)==lstr){
		   msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		   return false;
		}

		if (str.indexOf(dot)==-1 || str.indexOf(dot)==0 || str.indexOf(dot)==lstr){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		}

		 if (str.indexOf(at,(lat+1))!=-1){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }

		 if (str.substring(lat-1,lat)==dot || str.substring(lat+1,lat+2)==dot){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }

		 if (str.indexOf(dot,(lat+2))==-1){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }
		
		 if (str.indexOf(" ")!=-1){
		    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    		//setfocus(vfld);
		    return false;
		 }
		 
	if (!email.test(tfld)) {
    msg (ifld, "error", "ERROR: Not a valid e-mail address.");
    //setfocus(vfld);
    return false;
  }

  var email2 = /^[A-Za-z][\w.-]+@\w[\w.-]+\.[\w.-]*[A-Za-z][A-Za-z]$/
  if (!email2.test(tfld)) 
    msg (ifld, "warn", "Unusual e-mail address - check if correct");
  else
    msg (ifld, "display", "Required");
  return true;
};
function isAlphaNumeric(val)
{
if (val.match(/^[a-zA-Z0-9]+$/))
{
return true;
}
else
{
return false;
} 
}

function validatePassword(vfld,   // element to be validated
                         ifld )  // id of element to receive info/error msg
{
  var stat = commonCheck (vfld, ifld, true);
  if (stat != proceed) return stat;
  var tfld = trim(vfld.value);  // value of field with whitespace trimmed off
  var lstr=tfld.length;

	if (lstr <= 7){
				msg (ifld, "error", "ERROR: Password is too short");
    		alert("Password must be atleast 8 characters.");
		   	return false;
		}
	
	var re = /^\w*(?=\w*\d)(?=\w*[a-z])\w*$/
		if (!re.test(tfld)) { 
			msg (ifld, "error", "ERROR: Invalid Password");
			alert("Password must contain both letters and numbers and no symboles.");
    	return false;
  	}

  msg (ifld, "display", "Required");  
  return true;
};
function validatePassword2  (vfld,   // element to be validated
                         ifld,   // id of element to receive info/error msg
                         reqd,	// true if required
                         vfld2)   // true if required
{
  var stat = commonCheck (vfld, ifld, reqd);
  if (stat != proceed) return stat;
	
  var tfld = trim(vfld.value);  // value of field with whitespace trimmed off
  var tfld2 = trim (document.getElementById(vfld2).value); // value of field with whitespace trimmed off
	
	//check to make sure both e-mail fields match
	if (tfld != tfld2){
				msg (ifld, "error", "ERROR: Passwords do not match.");
    		//setfocus(vfld);
		   	return false;
		}
  var str = tfld;
		msg (ifld, "display", "Required");
  return true;
};
// -----------------------------------------
//            validateTelnr
// Validate telephone number
// Returns true if so (and also if could not be executed because of old browser)
// Permits spaces, hyphens, brackets and leading +
// -----------------------------------------
function validateTelnr(vfld,   // element to be validated
                         ifld,
                         reqd)  // id of element to receive info/error msg
{
  var stat = commonCheck (vfld, ifld, true);
  if (stat != proceed) return stat;

  msg (ifld, "display", "Required");  
  return true;
};

function validateTelnr_old  (vfld,   // element to be validated
                         ifld,   // id of element to receive info/error msg
                         reqd)   // true if required
{
  var stat = commonCheck (vfld, ifld, reqd);
  if (stat != proceed) return stat;

  var tfld = trim(vfld.value);  // value of field with whitespace trimmed off
  var telnr = /^\+?[0-9 ()-]+[0-9]$/
  if (!telnr.test(tfld)) {
    msg (ifld, "error", "ERROR: not a valid telephone number. Characters permitted are digits, space ()- and leading +");
    //setfocus(vfld);
    return false;
  }

  var numdigits = 0;
  for (var j=0; j<tfld.length; j++)
    if (tfld.charAt(j)>='0' && tfld.charAt(j)<='9') numdigits++;

  if (numdigits<6) {
    msg (ifld, "error", "ERROR: " + numdigits + " digits - too short");
    //setfocus(vfld);
    return false;
  }

  if (numdigits>14)
    msg (ifld, "warn", numdigits + " digits - check if correct");
  else { 
    if (numdigits<10)
      msg (ifld, "warn", "Only " + numdigits + " digits - check if correct");
    else
      msg (ifld, "display", "Required");
  }
  return true;
};

// -----------------------------------------
//             validateAge
// Validate person's age
// Returns true if OK 
// -----------------------------------------

function validateAge    (vfld,   // element to be validated
                         ifld,   // id of element to receive info/error msg
                         reqd)   // true if required
{
  var stat = commonCheck (vfld, ifld, reqd);
  if (stat != proceed) return stat;

  var tfld = trim(vfld.value);
  var ageRE = /^[0-9]{1,3}$/
  if (!ageRE.test(tfld)) {
    msg (ifld, "error", "ERROR: not a valid age");
    //setfocus(vfld);
    return false;
  }

  if (tfld>=200) {
    msg (ifld, "error", "ERROR: not a valid age");
    //setfocus(vfld);
    return false;
  }

  if (tfld>110) msg (ifld, "warn", "Older than 110: check correct");
  else {
    if (tfld<7) msg (ifld, "warn", "Bit young for this, aren't you?");
    else        msg (ifld, "display", "Required");
  }
  return true;
};

function confirmCancel(delUrl) {
  if (confirm("Are you sure you want to cancel? Any changes will be lost.")) {
    document.location = delUrl;
  }
}

function checkCreditCard (cardnumber, cardname, ifld) {

  // Array to hold the permitted card characteristics
  var cards = new Array();

  // Define the cards we support. You may add addtional card types.
  
  //  Name:      As in the selection box of the form - must be same as user's
  //  Length:    List of possible valid lengths of the card number for the card
  //  prefixes:  List of possible prefixes for the card
  //  checkdigit Boolean to say whether there is a check digit
  
  cards [0] = {name: "Visa", 
               length: "13,16", 
               prefixes: "4",
               checkdigit: true};
  cards [1] = {name: "MasterCard", 
               length: "16", 
               prefixes: "50,51,52,53,54,55",
               checkdigit: true};
  cards [2] = {name: "DinersClub", 
               length: "14,", 
               prefixes: "300,301,302,303,304,305,36,38",
               checkdigit: true};
  cards [3] = {name: "CarteBlanche", 
               length: "14", 
               prefixes: "300,301,302,303,304,305,36,38",
               checkdigit: true};
  cards [4] = {name: "AmEx", 
               length: "15", 
               prefixes: "34,37",
               checkdigit: true};
  cards [5] = {name: "Discover", 
               length: "16", 
               prefixes: "6011",
               checkdigit: true};
  cards [6] = {name: "JCB", 
               length: "15,16", 
               prefixes: "3,1800,2131",
               checkdigit: true};
  cards [7] = {name: "Enroute", 
               length: "15", 
               prefixes: "2014,2149",
               checkdigit: true};
               
  // Establish card type
  var cardType = -1;
  for (var i=0; i<cards.length; i++) {

    // See if it is this card (ignoring the case of the string)
    if (cardname.toLowerCase () == cards[i].name.toLowerCase()) {
      cardType = i;
      break;
    }
  }
  
  // If card type not found, report an error
  if (cardType == -1) {
     msg (ifld, "error", "ERROR: Unknown card type");
     return false; 
  }
   
  // Ensure that the user has provided a credit card number
  if (cardnumber.length == 0)  {
     msg (ifld, "error", "ERROR: No card number provided");
     return false; 
  }
  
  // Check that the number is numeric, although we do permit a space to occur  
  // every four digits. 
  var cardNo = cardnumber
  var cardexp = /^([0-9]{4})\s?([0-9]{4})\s?([0-9]{4})\s?([0-9]{1,4})$/;
  if (!cardexp.exec(cardNo))  {
  	 if (cardNo.indexOf('#') > -1){
  		msg (ifld, "display", "Required");
      return true; 
  	 } else {
  		msg (ifld, "error", "ERROR: Credit card number is in invalid format");
      return false; 
  	}
     
  }
    
  // Now remove any spaces from the credit card number
  cardexp.exec(cardNo);
  cardNo = RegExp.$1 + RegExp.$2 + RegExp.$3 + RegExp.$4;
       
  // Now check the modulus 10 check digit - if required
  if (cards[cardType].checkdigit) {
    var checksum = 0;                                  // running checksum total
    var mychar = "";                                   // next char to process
    var j = 1;                                         // takes value of 1 or 2
  
    // Process each digit one by one starting at the right
    var calc;
    for (i = cardNo.length - 1; i >= 0; i--) {
    
      // Extract the next digit and multiply by 1 or 2 on alternative digits.
      calc = Number(cardNo.charAt(i)) * j;
    
      // If the result is in two digits add 1 to the checksum total
      if (calc > 9) {
        checksum = checksum + 1;
        calc = calc - 10;
      }
    
      // Add the units element to the checksum total
      checksum = checksum + calc;
    
      // Switch the value of j
      if (j ==1) {j = 2} else {j = 1};
    } 
  
    // All done - if checksum is divisible by 10, it is a valid modulus 10.
    // If not, report an error.
    if (checksum % 10 != 0)  {
     msg (ifld, "error", "ERROR: Credit card number is invalid");
     return false; 
    }
  }  

  // The following are the card-specific checks we undertake.
  var LengthValid = false;
  var PrefixValid = false; 
  var undefined; 

  // We use these for holding the valid lengths and prefixes of a card type
  var prefix = new Array ();
  var lengths = new Array ();
    
  // Load an array with the valid prefixes for this card
  prefix = cards[cardType].prefixes.split(",");
      
  // Now see if any of them match what we have in the card number
  for (i=0; i<prefix.length; i++) {
    var exp = new RegExp ("^" + prefix[i]);
    if (exp.test (cardNo)) PrefixValid = true;
  }
      
  // If it isn't a valid prefix there's no point at looking at the length
  if (!PrefixValid) {
     msg (ifld, "error", "ERROR: Credit card number is invalid");
     return false; 
  }
    
  // See if the length is valid for this card
  lengths = cards[cardType].length.split(",");
  for (j=0; j<lengths.length; j++) {
    if (cardNo.length == lengths[j]) LengthValid = true;
  }
  
  // See if all is OK by seeing if the length was valid. We only check the 
  // length if all else was hunky dory.
  if (!LengthValid) {
     msg (ifld, "error", "ERROR: Credit card number has an inappropriate number of digits");
     return false; 
  };   
  
  // The credit card is in the required format.
  msg (ifld, "display", "Required");  
  return true;
}

function disableForm(theform) {
	if (document.all || document.getElementById) {
		for (i = 0; i < theform.length; i++) {
		var tempobj = theform.elements[i];
		if (tempobj.type.toLowerCase() == "submit")
			tempobj.disabled = true;
		}
		return true;
	}
}

function allow_alpha(obj){
 if (/[^a-z]/i.test(obj.value))
  obj.value=obj.value.replace(/[^a-z]/gi,'')
  obj.value+=''
  obj.focus()
}

function allow_numeric(obj){
 if (/[^0-9]/i.test(obj.value))
  obj.value=obj.value.replace(/[^0-9]/g,'')
  obj.value+=''
  obj.focus()
}

function allow_alphaNumeric(obj){
 if (/[^\w]/i.test(obj.value))
  obj.value=obj.value.replace(/[^\w]/gi,'')
  obj.value+=''
  obj.focus()
}
function doSubmit(submitTypImage) {
	submitTypImage.disabled = true;
	submitTypImage.form.submit();
}

function stripChars(obj){ // Strips out illegal characters from the text field
     var pattern = /[^\dA-Z]/i;     // Disallowed characters
     var theValue = obj.value;
     theValue = theValue.replace(pattern,'');
     obj.value = theValue;
     
}
