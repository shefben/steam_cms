var _____WB$wombat$assign$function_____=function(name){return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name))||self[name];};if(!self.__WB_pmw){self.__WB_pmw=function(obj){this.__WB_source=obj;return this;}}{
let window = _____WB$wombat$assign$function_____("window");
let self = _____WB$wombat$assign$function_____("self");
let document = _____WB$wombat$assign$function_____("document");
let location = _____WB$wombat$assign$function_____("location");
let top = _____WB$wombat$assign$function_____("top");
let parent = _____WB$wombat$assign$function_____("parent");
let frames = _____WB$wombat$assign$function_____("frames");
let opens = _____WB$wombat$assign$function_____("opens");
var selStates = new Array();
var currentModal = false;
var modalDismissHandler = false;

function showGotSteamModal( contentEl, steamURL, appName )
{
	$('gotSteam_SteamURL').href = steamURL;
	$('gotSteam_AppName').update( appName );
	showModal( contentEl );
}

function showModal(contentEl)
{
	// hide selects, which have an infinitely high z-index in IE
	sels = document.getElementsByTagName('select');
	selStates.length = 0;
	for(x=0;x<sels.length;x++)
	{
		selStates.push((sels[x].style.visibility == undefined ? 'visible' : sels[x].style.visibility));
		sels[x].style.visibility = 'hidden';
	}
	
	bgEl = document.getElementById('modalBG');
	if(!bgEl)
	{
		bgEl = document.createElement('div');
		bgEl.id = 'modalBG';
	}
	new Effect.Appear( bgEl, { from: 0.0, to: 0.8, duration: 0.4 } );
	
	cEl = document.getElementById(contentEl);
	cEl.style.display = 'block';
	cIframe = document.getElementById(contentEl+'_iframe');
	if(cIframe)
	{
		cIframe.src = eval(contentEl+'_iframe_src');
	}	
	
	currentModal = contentEl;
	
	modalSizing();


	Event.observe( window, 'resize', modalSizing );
	Event.observe( window, 'scroll', modalSizing );
	
	modalDismissHandler = RegisterPopupDismissal( hideModal.bind( null, contentEl ), cEl, true );
}

function modalSizing()
{
	if(currentModal != false)
	{
		w = document.viewport.getWidth();
		h = document.viewport.getHeight();
		sl = document.viewport.getScrollOffsets().left;
		st = document.viewport.getScrollOffsets().top;

		bgEl = document.getElementById('modalBG');
		bgEl.style.top = 0 + 'px';
		bgEl.style.left = 0 + 'px';
		bgEl.style.width = document.body.getWidth() + 'px';
		bgEl.style.height = document.body.getHeight() + 'px';

		cEl = document.getElementById(currentModal);
		cw = cEl.offsetWidth;
		ch = cEl.offsetHeight;
		t = (Math.floor((h / 2) - (ch / 2)) + st);
		l = (Math.floor((w / 2) - (cw / 2)) + sl);
		cEl.style.top = (t < 0 ? 0 : t) + 'px';
		cEl.style.left = (l < 0 ? 0 : l) + 'px';
	}
}

function hideModal(contentEl)
{
	
	sels = document.getElementsByTagName('select');
	for(x=0;x<sels.length;x++)
	{
		sels[x].style.visibility = selStates[x];
	}
	
	new Effect.Fade( 'modalBG', { duration: 0.2 } );
	document.getElementById(contentEl).style.display = 'none';
	
	currentModal = false;


	Event.stopObserving( window, 'resize', modalSizing );
	Event.stopObserving( window, 'scroll', modalSizing );
	if ( modalDismissHandler ) modalDismissHandler.unregister();
}

function modalAlert(msg)
{
	modalEl = document.getElementById('modalAlert');
	if(modalEl)
	{
		for(x=0;x<modalEl.childNodes.length;x++)
		{
			modalEl.removeChild(modalEl.childNodes[x]);
		}
		modalEl.parentNode.removeChild(modalEl);
	}
	
	modalEl = document.createElement('div');
	
}


}
/*
     FILE ARCHIVED ON 19:56:15 Jun 04, 2010 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 05:55:00 Dec 27, 2025.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 3.417
  exclusion.robots: 0.016
  exclusion.robots.policy: 0.008
  esindex: 0.009
  cdx.remote: 9.039
  LoadShardBlock: 126.513 (3)
  PetaboxLoader3.datanode: 103.26 (4)
  load_resource: 37.706
*/