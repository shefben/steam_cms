on(rollOver){
   var slc = this.sliceNum;
   var pieArea = _root.pie_mc["pie_mc_area" + slc];
   sliceColor = new Color(pieArea);
   _global.myoldColor = sliceColor.getRGB();
   sliceColor.setRGB(16777215);
   _root.attachMovie("ctn_callOut","callOut",10000);
   var coGrid = new flash.geom.Rectangle(1,1,8,8);
   _root.callOut.mc_callOut_bg.scale9Grid = coGrid;
   _root.callOut._y = 100;
   _root.callOut._x = 100;
   _root.callOut.tf_callOut.autoSize = true;
   _root.callOut.mc_callOut_handle._alpha = 0;
   keyColor = new Color(this);
   _global.myoldKeyColor = keyColor.getRGB();
   keyColor.setRGB(16777215);
   _root.callOut.tf_callOut.text = _root.pie_mc["pie_mc_area" + slc].mc_pie_slice0.dataValue + " " + _global.Ylab;
   _root.callOut.mc_callOut_bg._width = _root.callOut.tf_callOut._width;
}
