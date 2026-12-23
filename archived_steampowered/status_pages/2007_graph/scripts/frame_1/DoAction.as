function loadCheck()
{
   if(data_xml.loaded != true)
   {
      _root.ctn_loading.gotoAndStop(3);
      delete loaderInterval;
   }
}
function FormatNumber(toFormat, formatType)
{
   if(formatType == "currency")
   {
      return FormatAsDollars(toFormat,undefined,true);
   }
   if(formatType == "thousand")
   {
      return Number(toFormat) / 1000 + "k";
   }
   if(formatType == "million")
   {
      return toFormat / 1000000 + "M";
   }
   if(formatType == "percent")
   {
      var _loc3_ = Math.round(100 * Number(toFormat));
      return Number(_loc3_) / 100 + " %";
   }
}
function FormatAsDollars(amount, isCents, hideCents)
{
   if(isNan(amount))
   {
      return NaN;
   }
   if(isCents != "isCents")
   {
      amount *= 100;
      amount = Math.round(amount);
   }
   amount = String(Math.floor(amount));
   if(amount.length == 1)
   {
      return "$0.0" + amount;
   }
   if(amount.length == 2)
   {
      return "$0." + amount;
   }
   cents = amount.slice(-2);
   amount = amount.substring(0,amount.length - 2);
   dollars = [];
   do
   {
      dollars.push(amount.slice(-3));
      amount = amount.substring(0,amount.length - 3);
   }
   while(amount.length > 3);
   
   if(amount.length)
   {
      dollars.push(amount);
   }
   dollars.reverse();
   if(hideCents)
   {
      return "$" + dollars.join();
   }
   return "$" + dollars.join() + "." + cents;
}
function()
{
   var _loc24_ = _global.maxYrange;
   var _loc12_ = _global.minYrange;
   var _loc23_ = _global.maxYrange_right;
   var _loc11_ = _global.minYrange_right;
   var _loc34_ = 1;
   var _loc35_ = true;
   var _loc10_ = _global.graphHeight;
   var _loc29_ = _global.dataSet.member_1.childNodes;
   if(_global.showYlab != "false")
   {
      if(_global.YlabCount == undefined)
      {
         var _loc22_ = int(_loc10_ / 30);
         var _loc46_ = 30;
      }
      else
      {
         _loc22_ = _global.YlabCount;
         _loc46_ = (Number(_loc10_) - 3) / Number(_loc22_);
      }
      var _loc7_ = 0;
      while(_loc7_ <= _loc22_)
      {
         var _loc43_ = (Number(_loc24_) - Number(_loc12_)) / _loc22_ * (_loc22_ - _loc7_) + Number(_loc12_);
         var _loc17_ = new TextFormat();
         _loc17_.bold = true;
         _loc17_.font = "Arial";
         _loc17_.size = 10;
         _loc17_.align = "right";
         if(_global.YlabColor != undefined)
         {
            _loc17_.color = _global.YlabColor;
         }
         else
         {
            _loc17_.color = 8355711;
         }
         _root.createTextField("tf_ylab_" + _loc7_,300 + _loc7_,2,5 + int(_loc46_ * _loc7_),49,15);
         _root["tf_ylab_" + _loc7_].setNewTextFormat(_loc17_);
         if(_global.YlabFormat != undefined)
         {
            _root["tf_ylab_" + _loc7_].text = FormatNumber(_loc43_,_global.YlabFormat);
         }
         else
         {
            var _loc51_ = Number(_loc43_) / 100 * 100;
            var _loc47_ = Math.round(100 * Number(_loc51_));
            _root["tf_ylab_" + _loc7_].text = Number(_loc47_) / 100;
         }
         if(_global.showYlab_right == "true")
         {
            var _loc41_ = (Number(_loc23_) - Number(_loc11_)) / _loc22_ * (_loc22_ - _loc7_) + Number(_loc11_);
            var _loc20_ = new TextFormat();
            _loc20_.bold = true;
            _loc20_.font = "Arial";
            _loc20_.size = 10;
            _loc20_.align = "left";
            _loc20_.color = _global.YlabColor_right;
            _root.ctn_tf_right.createTextField("tf_ylab_right_" + _loc7_,100 + _loc7_,0,int(_loc46_ * _loc7_),49,15);
            _root.ctn_tf_right["tf_ylab_right_" + _loc7_].setNewTextFormat(_loc20_);
            if(_global.YlabFormat_right != undefined)
            {
               _root.ctn_tf_right["tf_ylab_right_" + _loc7_].text = FormatNumber(_loc41_,_global.YlabFormat_right);
            }
            else
            {
               _loc51_ = Number(_loc41_) / 100 * 100;
               _loc47_ = Math.round(100 * Number(_loc51_));
               _root.ctn_tf_right["tf_ylab_right_" + _loc7_].text = Number(_loc47_) / 100;
            }
         }
         if(_loc7_ > 0 && _loc7_ <= _loc22_)
         {
            _root.ctn_graph.attachMovie("ctn_horiz_div","ctn_horiz_div" + _loc7_,100 + _loc7_);
            _root.ctn_graph["ctn_horiz_div" + _loc7_]._y = 8 + int(_loc46_ * _loc7_);
         }
         _loc7_ = _loc7_ + 1;
      }
   }
   var _loc8_ = 0;
   while(_loc8_ < _loc29_.length)
   {
      var _loc45_ = _loc29_[_loc8_].firstChild.nodeValue;
      if(_loc8_ == 1 && _global.maxYrange_right != undefined)
      {
         var _loc50_ = (- (_loc45_ - Number(_loc11_)) / (Number(_loc23_) - Number(_loc11_))) * Number(_loc10_);
      }
      else
      {
         _loc50_ = (- (_loc45_ - Number(_loc12_)) / (Number(_loc24_) - Number(_loc12_))) * Number(_loc10_);
      }
      _global["pen_ypos" + _loc8_] = _loc50_;
      _root.createEmptyMovieClip("pen_mc" + _loc8_,6 + _loc8_);
      _root["pen_mc" + _loc8_]._x = 60;
      _root["pen_mc" + _loc8_]._y = Number(_loc10_) + 10;
      _root["pen_mc" + _loc8_].lineStyle(1,_global.legendData[_loc8_].attributes.clr,101 + _loc8_,false,"none","none","round");
      _root["pen_mc" + _loc8_].moveTo(0,_global["pen_ypos" + _loc8_]);
      if(_global.legendData[_loc8_].attributes.showProjection == "true")
      {
         var _loc39_ = dataSet.length - _global.legendData[_loc8_].attributes.projectionRange;
      }
      _loc8_ = _loc8_ + 1;
   }
   if(_global.legendData.length > 0)
   {
      var _loc9_ = 0;
      while(_loc9_ < _global.legendData.length)
      {
         _root.attachMovie("mc_line_legend","mc_line_legend" + _loc9_,650 + _loc9_);
         if(_loc9_ == 0)
         {
            _root["mc_line_legend" + _loc9_]._x = 56;
         }
         else
         {
            _root["mc_line_legend" + _loc9_]._x = _root["mc_line_legend" + (_loc9_ - 1)]._x + _root["mc_line_legend" + (_loc9_ - 1)]._width + 15;
         }
         _root["mc_line_legend" + _loc9_]._y = 12;
         var _loc48_ = new Color(_root["mc_line_legend" + _loc9_].clr);
         _loc48_.setRGB(_global.legendData[_loc9_].attributes.clr);
         _root["mc_line_legend" + _loc9_].tf_title.autoSize = true;
         _root["mc_line_legend" + _loc9_].tf_title.text = _global.legendData[_loc9_].firstChild.nodeValue;
         _loc9_ = _loc9_ + 1;
      }
   }
   _root.createEmptyMovieClip("lines_mc",4);
   _root.lines_mc._x = 60;
   _root.lines_mc._y = Number(_loc10_) + 10;
   _root.createEmptyMovieClip("detail_mc",10);
   _root.detail_mc._x = 60;
   _root.detail_mc._y = Number(_loc10_) + 10;
   var _loc3_ = 0;
   if(_loc3_ < dataSet.length)
   {
      var _loc49_ = _global.spacing;
      var _loc13_ = _global.dataSet[_loc3_].childNodes;
      var _loc32_ = _global.dataSet[_loc3_ - 1].childNodes;
      if(_global.spacing == "0")
      {
         var _loc21_ = _global.graphWidth - 10;
         var _loc19_ = _global.dataSet.length - 1;
         var _loc14_ = Math.round(_loc3_ * _loc21_ / _loc19_);
         var _loc25_ = Math.round((_loc3_ - 1) * _loc21_ / _loc19_);
         var _loc36_ = (_loc14_ - _loc25_) / 2;
         var _loc42_ = _loc36_ / 2;
         var _loc38_ = _loc25_ + _loc36_;
         var _loc40_ = _loc25_ + _loc42_;
         var _loc44_ = _loc25_ + _loc36_ + _loc42_;
      }
      else
      {
         _loc14_ = Math.round(_loc3_ * _loc49_);
      }
      var _loc6_ = 0;
      if(_loc6_ <= _loc29_.length)
      {
         _loc29_ = _global.dataSet.member_1.childNodes;
         _loc45_ = _loc29_.member_1.firstChild.nodeValue;
         if(_loc6_ == 1 && _global.maxYrange_right != undefined)
         {
            var _loc18_ = (_loc13_[_loc6_].firstChild.nodeValue - Number(_loc11_)) / (Number(_loc23_) - Number(_loc11_)) * Number(_loc10_);
            var _loc15_ = (_loc32_[_loc6_].firstChild.nodeValue - Number(_loc11_)) / (Number(_loc23_) - Number(_loc11_)) * Number(_loc10_);
            var _loc28_ = (_loc18_ - _loc15_) / 2 + _loc15_;
         }
         else
         {
            _loc18_ = (_loc13_[_loc6_].firstChild.nodeValue - Number(_loc12_)) / (Number(_loc24_) - Number(_loc12_)) * Number(_loc10_);
            _loc15_ = (_loc32_[_loc6_].firstChild.nodeValue - Number(_loc12_)) / (Number(_loc24_) - Number(_loc12_)) * Number(_loc10_);
            _loc28_ = (_loc18_ - _loc15_) / 2 + _loc15_;
         }
         _global["halfYpos_" + _loc6_] = _loc28_;
         _global["lastYpos_" + _loc6_] = _loc15_;
         _global["ypos_" + _loc6_] = _loc18_;
         _loc6_ = _loc6_ + 1;
      }
   }
}
_global.dataURL = _root.dataURL;
_global;
"start_Lines";
