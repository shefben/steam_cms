on(rollOver){
   _root.attachMovie("ctn_callOut","callOut",10000);
   var coGrid = new flash.geom.Rectangle(1,1,8,8);
   _root.callOut.mc_callOut_bg.scale9Grid = coGrid;
   _root.callOut._y = 100;
   _root.callOut._x = 100;
   _root.callOut.tf_callOut.autoSize = true;
   _root.callOut.tf_callOut.text = this.dataValue + " " + _global.Ylab;
   _root.callOut.mc_callOut_bg._width = _root.callOut.tf_callOut._width;
   _root.callOut.mc_callOut_handle._alpha = 0;
   sliceColor = new Color(_parent);
   _global.myoldColor = sliceColor.getRGB();
   sliceColor.setRGB(16777215);
   var slc = _parent.sliceNum;
   keyColor = new Color(_root.pie_mc["mc_pie_key" + slc]);
   _global.myoldKeyColor = keyColor.getRGB();
   keyColor.setRGB(16777215);
}
