function(success)
{
   if(success == true)
   {
      _global.topData = data_xml.firstChild.childNodes;
      _global.spacing = _global.topData.member_1.attributes.spacing;
      _global.disp = _global.topData.member_1.attributes.disp;
      _global.points = data_xml.firstChild.firstChild.nextSibling.childNodes;
      var _loc9_ = Number(_global.topData.member_2.attributes.maxRange) + Number(_global.topData.member_2.attributes.maxRange / 10);
      var _loc4_ = Number(_global.topData.member_2.attributes.minRange) - Number(_global.topData.member_2.attributes.maxRange / 10);
      var _loc10_ = - 54 / (_loc9_ - _loc4_) * (_global.points.member_1.attributes.allies - _loc4_);
      var _loc11_ = - 54 / (_loc9_ - _loc4_) * (_global.points.member_1.attributes.axis - _loc4_);
      _root.createEmptyMovieClip("pen_allies",5);
      _root.createEmptyMovieClip("pen_axis",4);
      _root.pen_allies._x = 10;
      _root.pen_axis._x = 10;
      _root.pen_allies._y = 54;
      _root.pen_axis._y = 54;
      _root.pen_allies.lineStyle(2,5069873,100);
      _root.pen_axis.lineStyle(2,10435106,100);
      _root.pen_allies.moveTo(10,_loc10_);
      _root.pen_axis.moveTo(10,_loc11_);
      _root.createEmptyMovieClip("detail_mc",-100);
      _root.detail_mc._x = 10;
      _root.detail_mc._y = 54;
      var _loc3_ = 0;
      if(_loc3_ < _global.points.length)
      {
         var _loc5_ = Number(_loc3_ * _global.spacing) + 10;
         var _loc7_ = Number(_loc3_ * _global.spacing) + 10;
         var _loc8_ = - 54 / (_loc9_ - _loc4_) * (_global.points[_loc3_].attributes.allies - _loc4_);
         var _loc6_ = - 54 / (_loc9_ - _loc4_) * (_global.points[_loc3_].attributes.axis - _loc4_);
         _root.pen_allies.lineTo(_loc5_,_loc8_);
         _root.pen_axis.lineTo(_loc7_,_loc6_);
         _root.detail_mc.attachMovie("ctn_hourline","ctn_hourline" + _loc3_,-300 + _loc3_);
         _root.detail_mc["ctn_hourline" + _loc3_]._y = -54;
         _root.detail_mc["ctn_hourline" + _loc3_]._x = _loc5_;
         §§push(_root.detail_mc["ctn_hourline" + _loc3_].tf_hour);
         §§push("text");
         §§push(_global.points[_loc3_]);
         §§push("attributes");
      }
   }
}
_global.dataURL = _root.dataURL;
Stage.align = "TL";
_global.loadXML = function()
{
   data_xml = new XML();
   data_xml.onLoad = _global.start_Graph;
   data_xml.load(_global.dataURL);
   data_xml.ignoreWhite = true;
};
§§push(_global);
§§push("start_Graph");
while(true)
{
   §§pop()[§§pop()] = §§pop()[function(success)
   {
      if(success == true)
      {
         _global.topData = data_xml.firstChild.childNodes;
         _global.spacing = _global.topData.member_1.attributes.spacing;
         _global.disp = _global.topData.member_1.attributes.disp;
         _global.points = data_xml.firstChild.firstChild.nextSibling.childNodes;
         var _loc9_ = Number(_global.topData.member_2.attributes.maxRange) + Number(_global.topData.member_2.attributes.maxRange / 10);
         var _loc4_ = Number(_global.topData.member_2.attributes.minRange) - Number(_global.topData.member_2.attributes.maxRange / 10);
         var _loc10_ = - 54 / (_loc9_ - _loc4_) * (_global.points.member_1.attributes.allies - _loc4_);
         var _loc11_ = - 54 / (_loc9_ - _loc4_) * (_global.points.member_1.attributes.axis - _loc4_);
         _root.createEmptyMovieClip("pen_allies",5);
         _root.createEmptyMovieClip("pen_axis",4);
         _root.pen_allies._x = 10;
         _root.pen_axis._x = 10;
         _root.pen_allies._y = 54;
         _root.pen_axis._y = 54;
         _root.pen_allies.lineStyle(2,5069873,100);
         _root.pen_axis.lineStyle(2,10435106,100);
         _root.pen_allies.moveTo(10,_loc10_);
         _root.pen_axis.moveTo(10,_loc11_);
         _root.createEmptyMovieClip("detail_mc",-100);
         _root.detail_mc._x = 10;
         _root.detail_mc._y = 54;
         var _loc3_ = 0;
         if(_loc3_ < _global.points.length)
         {
            var _loc5_ = Number(_loc3_ * _global.spacing) + 10;
            var _loc7_ = Number(_loc3_ * _global.spacing) + 10;
            var _loc8_ = - 54 / (_loc9_ - _loc4_) * (_global.points[_loc3_].attributes.allies - _loc4_);
            var _loc6_ = - 54 / (_loc9_ - _loc4_) * (_global.points[_loc3_].attributes.axis - _loc4_);
            _root.pen_allies.lineTo(_loc5_,_loc8_);
            _root.pen_axis.lineTo(_loc7_,_loc6_);
            _root.detail_mc.attachMovie("ctn_hourline","ctn_hourline" + _loc3_,-300 + _loc3_);
            _root.detail_mc["ctn_hourline" + _loc3_]._y = -54;
            _root.detail_mc["ctn_hourline" + _loc3_]._x = _loc5_;
            §§push(_root.detail_mc["ctn_hourline" + _loc3_].tf_hour);
            §§push("text");
            §§push(_global.points[_loc3_]);
            §§push("attributes");
         }
      }
   }].dist;
   var _loc3_ = _loc3_ + 1;
   if(_loc3_ >= _global.points.length)
   {
      break;
   }
   var _loc5_ = Number(_loc3_ * _global.spacing) + 10;
   var _loc7_ = Number(_loc3_ * _global.spacing) + 10;
   var _loc8_ = - 54 / (_loc9_ - _loc4_) * (_global.points[_loc3_].attributes.allies - _loc4_);
   var _loc6_ = - 54 / (_loc9_ - _loc4_) * (_global.points[_loc3_].attributes.axis - _loc4_);
   _root.pen_allies.lineTo(_loc5_,_loc8_);
   _root.pen_axis.lineTo(_loc7_,_loc6_);
   _root.detail_mc.attachMovie("ctn_hourline","ctn_hourline" + _loc3_,-300 + _loc3_);
   _root.detail_mc["ctn_hourline" + _loc3_]._y = -54;
   _root.detail_mc["ctn_hourline" + _loc3_]._x = _loc5_;
   §§push(_root.detail_mc["ctn_hourline" + _loc3_].tf_hour);
   §§push("text");
   §§push(_global.points[_loc3_]);
   §§push("attributes");
}
