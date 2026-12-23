on(releaseOutside, rollOut){
   this.pieOut();
   var slc = _parent.sliceNum;
   new Color(_parent).setTransform({ra:100,rb:null,ba:100,bb:null,ga:100,gb:null,aa:100,ab:null});
   new Color(_root.pie_mc["mc_pie_key" + slc]).setTransform({ra:100,rb:null,ba:100,bb:null,ga:100,gb:null,aa:100,ab:null});
   _root.callOut.removeMovieClip();
}
