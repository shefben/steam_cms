var _____WB$wombat$assign$function_____ = function(name) {return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name)) || self[name]; };
if (!self.__WB_pmw) { self.__WB_pmw = function(obj) { this.__WB_source = obj; return this; } }
{
  let window = _____WB$wombat$assign$function_____("window");
  let self = _____WB$wombat$assign$function_____("self");
  let document = _____WB$wombat$assign$function_____("document");
  let location = _____WB$wombat$assign$function_____("location");
  let top = _____WB$wombat$assign$function_____("top");
  let parent = _____WB$wombat$assign$function_____("parent");
  let frames = _____WB$wombat$assign$function_____("frames");
  let opener = _____WB$wombat$assign$function_____("opener");

function showBranch(branch){ 
   var objBranch = document.getElementById(branch); 
   var sClosed = "[+] " + branch; 
   var sOpen = "[-] " + branch; 
   var objTwig = document.getElementById(branch + "-link"); 
   if(objBranch.style.display=="block") 
       { 
       objBranch.style.display="none"; 
       objTwig.innerHTML = sClosed; 
       } 
   else 
       { 
       objBranch.style.display="block"; 
       objTwig.innerHTML = sOpen; 
       } 
} 


}
/*
     FILE ARCHIVED ON 02:08:56 Feb 05, 2007 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 23:24:06 Jun 22, 2025.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 0.86
  exclusion.robots: 0.039
  exclusion.robots.policy: 0.024
  esindex: 0.016
  cdx.remote: 22.285
  LoadShardBlock: 37.275 (3)
  PetaboxLoader3.datanode: 76.742 (4)
  load_resource: 208.847
  PetaboxLoader3.resolve: 149.29
*/