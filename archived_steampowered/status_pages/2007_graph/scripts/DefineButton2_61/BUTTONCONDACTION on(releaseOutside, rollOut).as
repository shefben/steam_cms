on(releaseOutside, rollOut){
   var slc = this.sliceNum;
   new Color(this).setTransform({ra:100,rb:null,ba:100,bb:null,ga:100,gb:null,aa:100,ab:null});
   new Color(_root.pie_mc["pie_mc_area" + slc]).setTransform({ra:100,rb:null,ba:100,bb:null,ga:100,gb:null,aa:100,ab:null});
   _root.callOut.removeMovieClip();
}
