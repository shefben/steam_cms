<!-- Begin

var sCafeOwner = "";
var sContactEmail = "";
var sContactEmail2 = "";
var sContactPhone = "";
var sContactAltPhone = "";
var sContactFax = "";
var sTechContactName = "";
var sTechContactEmail = "";
var sTechContactEmail2 = "";
var sTechContactPhone = "";
var sTechContactAltPhone = "";
var sTechContactFax = "";

function InitSaveVariables(form) {
sCafeOwner = form.sCafeOwner.value;
sContactEmail = form.sContactEmail.value;
sContactEmail2 = form.sContactEmail2.value;
sContactPhone = form.sContactPhone.value;
sContactAltPhone = form.sContactAltPhone.value;
sContactFax = form.sContactFax.value;

sTechContactName = form.sTechContactName.value;
sTechContactEmail = form.sTechContactEmail.value;
sTechContactEmail2 = form.sTechContactEmail2.value;
sTechContactPhone = form.sTechContactPhone.value;
sTechContactAltPhone = form.sTechContactAltPhone.value;
sTechContactFax = form.sTechContactFax.value;
}

function duplicate_data(form) {
if (form.copy.checked) {
InitSaveVariables(form);
form.sTechContactName.value = form.sCafeOwner.value;
form.sTechContactEmail.value = form.sContactEmail.value;
form.sTechContactEmail2.value = form.sContactEmail2.value;
form.sTechContactPhone.value = form.sContactPhone.value;
form.sTechContactAltPhone.value = form.sContactAltPhone.value;
form.sTechContactFax.value = form.sContactFax.value;
}
else {
form.sTechContactName.value = sTechContactName;
form.sTechContactEmail.value = sTechContactEmail;
form.sTechContactEmail2.value = sTechContactEmail2;
form.sTechContactPhone.value = sTechContactPhone;
form.sTechContactAltPhone.value = sTechContactAltPhone;
form.sTechContactFax.value = sTechContactFax;
   }
}

function duplicate_data_update(form) {
if (form.copy.checked) {
InitSaveVariables(form);
form.sTechContactName.value = form.sCafeOwner.value;
form.sTechContactEmail.value = form.sContactEmail.value;
form.sTechContactEmail2.value = form.sContactEmail2.value;
form.sTechContactPhone.value = form.sContactPhone.value;
form.sTechContactAltPhone.value = form.sContactAltPhone.value;
form.sTechContactFax.value = form.sContactFax.value;
}
}
//  End -->