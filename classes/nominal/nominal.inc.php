<?php
/**
 * dadan <developer7@gmail.com>
*/
class nominal
{
	var $anka1 = array("","satu ","dua ","tiga ","empat ","lima ","enam ","tujuh ","delapan ","sembilan ");
	var $anka2 = array("","se","dua ","tiga ","empat ","lima ","enam ","tujuh ","delapan ","sembilan ");
	var $arr1 = array("","","puluh ","ratus ");
	var $arr2 = array("","","belas ","ratus ");
	var $extra  = array("","","ribu ","juta ","miliar ","triliun ");
	function money2string($inp) /* {{{ */
	{	
		if($inp == 0) return "Nol";
		$length = strlen($inp);
		$num = array();
		for($i=$length/3; $i>0; $i--)
		{	
			$j++;
			$len = strlen($inp);
			if($len >=3)
			{
				$num[$i] = substr($inp,$len-3,3);
				$inp = substr($inp,0,$len-3);
			}
			else
			{
				$num[$i] = $inp;
			}
			$ext[$i] = $j;
		}
		ksort($num);
		foreach($num as $k=>$v)
		{
			if(strlen($v)==3)
			{
				$output .= $this->ratus($v,$ext[$k]);				
				if($v!=0) $output .= $this->extra[$ext[$k]];				
			}
			else
			{				
				if($this->extra[$ext[$k]]=='juta ' || $this->extra[$ext[$k]]=='miliar ' || $this->extra[$ext[$k]]=='triliun ') {
					if($this->puluh($v,$ext[$k])=='se') $output .= 'satu '.$this->extra[$ext[$k]];
					else $output .= $this->puluh($v,$ext[$k]).$this->extra[$ext[$k]];
				} else $output .= $this->puluh($v,$ext[$k]).$this->extra[$ext[$k]];
				
			}
		}
		return $output;
	}/* }}} */
	
	function ratus($num,$k) /*{{{*/
	{
		if($num == 0)return;
		if(substr($num,0,1)==0)return $this->puluh(substr($num,1,2));
		$len = strlen($num);
		$cur = substr($num,0,1);
		if($cur==1)
		{
			$out .= $this->anka2[$cur].$this->arr1[$len];
		}
		else
		{
			$out .= $this->anka1[$cur].$this->arr1[$len];
		}
		$num = substr($num,1,$len-1);
		return $out.$this->puluh($num,$k);
	} /*}}}*/
	
	function puluh($num,$k='')/* {{{ */
	{
		if($num==0) return;
		$len = strlen($num);
		$cur = substr($num,0,1);
		if($cur==0)
		{ 
			if($k==3 || $k==4 || $k=5 || $k==0 || $k==1) $angka=$this->anka1;
			else $angka = $this->anka2;
			return $angka[substr($num,1,1)];
		}
		$next = substr($num,1,1);
		if($cur==1)
		{	
			if($next==1)
			{
				$out .= $this->anka2[$cur].$this->arr2[$len];
			}
			elseif($next==0)
			{
				if($k==0 || $k==1 || $k==2 || $k==3)$angkaa = $this->anka2;
				else $angkaa = $this->anka1;				
				$out .= $angkaa[$cur].$this->arr1[$len];
			}
			else
			{
				$out .= $this->anka2[$next].$this->arr2[$len];
			}
		}
		else
		{
			$out .= $this->anka1[$cur].$this->arr1[$len];
			if($next!=0)
			$out .= $this->anka1[$next];
		}
		$num = substr($num,1,$len-1);
		return $out;
	}/* }}} */
}
?>
