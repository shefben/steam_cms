on(rollOver){
   this.attachMovie("ctn_callOut","callOut",1);
   this.callOut._y = -10;
   this.callOut.tf_callOut.autoSize = true;
   this.callOut.tf_callOut.text = this.mins;
   this.callOut.mc_callOut_bg._width = this.callOut.tf_callOut._width;
}
