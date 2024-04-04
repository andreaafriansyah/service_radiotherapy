<?

class myrtftohtml
{

  function myrtftohtml()
  {
  }
  
  function parse_rtftohtml($input)
  {
    return parse_rtftohtml($input);
  }
}

function htmlparser_text($htmltext) {
global $output,$fontleft;
global $flag_b,$flag_i,$flag_ul,$flag_font;
global $flag_table,$table_text,$flag_td;
global $table_special,$flag_u;
global $flag_b_r,$flag_i_r,$flag_u_r;
global $flag_caps,$ptext;

global $special_footnotes,$flag_image,$flag_image_doc;

if ($special_footnotes && !$flag_table && $flag_image_doc ) { /* ##1 images */

    $flgs=$fontleft;
    
    if ($flag_b) $flgs.="<b>";
    if ($flag_i) $flgs.="<i>";
    if ($flag_u) $flgs.="<u>";




    if ($flag_image) $htmltext=preg_replace("((##[0-9]*))","</td><tr><td>".$flgs."\\1",$htmltext,1);
    else {
	    $htmltext0=$htmltext;
	    $htmltext=preg_replace("((##[0-9]*))","<table><td>".$flgs."\\1",$htmltext,1);
	    if (strcmp($htmltext,$htmltext0)) $flag_image=1;
	    }
	    
}

/* special: end table */

if ($flag_caps) {
	$xinput=$htmltext;
$pattern=array("(a)","(‰)","(·)","(b)","(c)","(Ë)","(d)","(Ô)","(e)","(Ï)","(È)","(Î)","(f)","(g)","(h)","(i)","(Ì)","(j)","(k)","(l)","(µ)","(Â)","(m)","(n)","(Ò)","(Ú)","(o)","(Û)","(ˆ)","(Ù)","(p)","(q)","(r)","(‡)","(¯)","(s)","(π)","(t)","(ª)","(u)","(¸)","(˙)","(˘)","(v)","(w)","(x)","(y)","(˝)","(z)","(æ)");
$replace=array("A","ƒ","¡","B","C","»","D","œ","E","Ã","…","À","F","G","H","I","Õ","J","K","L","•","≈","M","N","—","“","O","”","÷","‘","P","Q","R","¿","ÿ","S","©","T","´","U","‹","⁄","Ÿ","V","W","X","Y","›","Z","Æ");
$xoutput=preg_replace($pattern,$replace,$xinput);

	$htmltext=$xoutput;
	}


if ($table_special && $flag_table) { 



if (strlen(trim($htmltext))>40) {



if ($flag_font) {$output.="</font>";$flag_font=0;$flag_caps=0;}

if ($flag_b) {$output.="</b>";$flag_b=0;$flag_b_r=0;}
if ($flag_i) {$output.="</i>";$flag_i=0;$flag_i_r=0;}
if ($flag_u) {$output.="</u>";$flag_u=0;$flag_u_r=0;}

if ($flag_td) {$output.="</td>";$flag_td=0;}

$output.="</table>";
$flag_table=0;

$output.="</p>$ptext$fontleft\n";


$output.="$htmltext";

return;

} }

/* table without <td>*/
if (!$flag_td && $flag_table) { $output.="<td>$fontleft\n";$flag_td=1;
				$flag_font=1;
/*				if ($flag_b_r && !$flag_b) {$output.="<b>";$flag_b=1;}
				if ($flag_i_r && !$flag_i) {$output.="<i>";$flag_i=1;}
				if ($flag_u_r && !$flag_u) {$output.="<u>";$flag_u=1;}
*/				
}

/* without font */

if (!$flag_font) {$output.="$fontleft\n";$flag_font=1;$flag_caps=0;}

/* td in the table */

if ($flag_td)	{



				if ($flag_b_r && !$flag_b) {$output.="<b>";$flag_b=1;}
				if ($flag_i_r && !$flag_i) {$output.="<i>";$flag_i=1;}
        			if ($flag_u_r && !$flag_u) {$output.="<u>";$flag_u=1;}


		 
		}



$output.="$htmltext";

}

function htmlparser_comment($htmltext) {
global $output,$struct,$par_html;
global $flag_caps,$ptext;
global $fontleft,$fontright,$fontcenter,$fontjustify;
global $footnote_stack,$footnote_count,$footnote_txt;


$htmltext=strtoupper($htmltext);


if ((!strncmp($htmltext,"SA ",3)) or (!strncmp($htmltext,"SB ",3))) {
    strtok($htmltext," ");
    $x=strtok(" ");
    $struct["SAB"]=$x;
    setparbr(!$x);
    return;
    }

switch ($htmltext) {

    case "CAPS": $flag_caps=1; break;
    case "ENDCAPS": $flag_caps=0; break;
    case "GROUP": spush(); break;
    case "UNGROUP": scmp();spop();break;
    
    case "PARD": /* reset */
    
    if (($struct["QC"]) or ($struct["QR"])) newpar("$ptext".$fontleft);
    
    $struct["QC"]=0;
    $struct["QR"]=0;
    
    $struct["SAB"]=0;
    
    setparbr(1);

    
    break;
    
    
    case "PAR":

    if ($struct["QC"]) newpar("<p align=\"center\">".$fontcenter);
    else if ($struct["QR"]) newpar("<p align=\"right\">".$fontright);
    else  newpar("$ptext".$fontleft); 
    
    break;
    
    case "QC": 
    
    if (!$struct["QC"]) {
    
    newpar("<p align=\"center\">".$fontcenter);

    $struct["QC"]=1; 
    $struct["QR"]=0;
    
    }


    break;
    
    case "QR":
    
    if (!$struct["QR"]) {

    newpar("<p align=\"right\">".$fontright);

    $struct["QC"]=0;
    $struct["QR"]=1;
    
    }

    break;
    
    case "QL":
    case "QJ":
    
    if ($struct["QC"] or $struct["QR"]) {
    newpar("$ptext".$fontleft);    
    
    $struct["QC"]=0;
    $struct["QR"]=0;
    
    }
    
    break;
    
    case "FOOTNOTE":
    

    
    if (!$struct["FOOTNOTE"]) {

    spush();
    $footnote_stack[$footnote_count++]["STRUCT"]=$struct;
    
    $struct["FOOTNOTE"]=1;
    $footnote_txt=$output;
    $output="";
    
    }
    break;
    
    case "CHFTN":
    
    if ($struct["FOOTNOTE"]) { 

    $fname="<a name=\"$footnote_count\"><a href=\"#xx$footnote_count\">".$footnotecolor1."[$footnote_count]".$footnotecolor2."</a>";
    $output.=" ".$fname." ";
    } else {
    $footnote_count++;

    $ftarget="<a name=\"xx$footnote_count\">&nbsp;<a href=\"#$footnote_count\">".$footnotecolor1."[$footnote_count]".$footnotecolor2."</a>";
    $output.=" ".$ftarget." ";
    $footnote_count--;
    }
    
    break;
    
    default: 
    $output.="<!--$htmltext-->";
    
    }
}

function htmlparser_command($htmltext){
global $output;
global $flag_b,$flag_i,$flag_ul,$flag_font;
global $flag_table,$table_text,$flag_td;
global $p_count;
global $table_special,$flag_u;
global $flag_b_r,$flag_i_r,$flag_u_r;
global $flag_caps,$ptext;
global $special_footnotes,$special_footnotes_flag,$fontleft,$fontleft0,$fontfootnote;
global $struct;
global $flag_li,$flag_ul;
global $no_small_footnotes;

global $flag_image;


$htmltext0=strtolower($htmltext);

switch($htmltext0) {

case "li":
$flag_li=1;
$output.="<li>";
break;

case "/li":
$flag_li=0;
$output.="</li>";
break;

case "ul":
$flag_ul=1;
$output.="<ul>";
break;

case "/ul":
$flag_ul=0;
$output.="</ul>";
break;

case "sup":
$output.="<sup>";
$struct["SUP"]=1;
break;

case "/sup":
$output.="</sup>";
$struct["SUP"]=0;
break;


case "/font":
$output.="</font>";
$flag_font=0;
$flag_caps=0; 
break;

case "b":
if (!$flag_b) {$output.="<b>"; $flag_b=1; $flag_b_r=1;} ;  break;


case "i":
if (!$flag_i) {$output.="<i>"; $flag_i=1; $flag_i_r=1;} ;    break;


case "u":
if (!$flag_u) {$output.="<u>"; $flag_u=1; $flag_u_r=1;} ; break;

case "/b":
$flag_b_r=0;
if ($flag_b) {$output.="</b>"; $flag_b=0; $flag_b_r=0; } ; break;


case "/i":
$flag_i_r=0;
if ($flag_i) {$output.="</i>"; $flag_i=0; $flag_i_r=0; } ; break;

case "/u":
$flag_u_r=0;
if ($flag_u) {$output.="</u>"; $flag_u=0; $flag_u_r=0 ; } ; break;


default:

if ($special_footnotes && !$special_footnotes_flag && !$no_small_footnotes) { 

    if (!strncmp($htmltext0,"a href=\"#xx",11)) {
	$special_footnotes_flag=1;
	$fontleft=$fontfootnote;

	$output.="<$htmltext>"; 
	return; }
} 
	


if (!strncmp($htmltext0,"font",4)) {
    if ($special_footnotes_flag) {
    	
	    $output.=$fontleft;
	    $flag_font=1; $flag_caps=0; return;
}	    

$flag_font=1; $flag_caps=0; $output.="<$htmltext>"; return; 

} 

elseif (!strncmp($htmltext0,"table",5)) {
	    $table_text=0;
	    if ($flag_table && $table_special) $output.="<tr>";
	    else {
		
		if ($flag_image) {
				    $output.="</b></i></u></td></table>";
				    if ($flag_b) $output.="<b>";
				    if ($flag_i) $output.="<i>";
				    if ($flag_u) $output.="<u>";

				    $flag_image=0;
				}
				
		spush(); $output.="<$htmltext>"; $flag_table=1;
		}
	    return;
	    } 
	    
             
elseif  (!strncmp($htmltext0,"/table",6)) {
     $table_text=0;
     if (!$table_special) {spop(); $output.="<$htmltext>"; $flag_table=0;}
     elseif ($flag_table)  {$output.="<tr>"; }
     return;
     } 
    
elseif (!strncmp($htmltext0,"td",2)) { 
$p_count=0;
$table_text=0;
if ($flag_td) { if ($flag_font) $output.="</font>"; $output.="</td>";}
$flag_td=1; $flag_font=0; 

$flag_b=0;
$flag_i=0;
$flag_u=0;

$output.="<$htmltext>";
return;}
elseif (!strncmp($htmltext0,"/td",3)) { 
$p_count=0;
if ($flag_b) {$output.="</b>";$flag_b=0;}
if ($flag_i) {$output.="</i>";$flag_i=0;}
if ($flag_u) {$output.="</u>";$flag_u=0;}
if ($flag_font) $output.="</font>";
$table_text=0;
$flag_td=0; $flag_font=0; 
$output.="<$htmltext>"; 
return;}
	
$output.="<$htmltext>";

}



}

function htmlparser($i)
{
$off=0;
$lng=strlen($i);
$maxx=$lng+1;

$comm_pos=-1;
$cmd_pos=-1;

do {

if ($off>=$maxx)  return;

if ($off>$comm_pos) {
    $comm_pos=strpos($i,"<!--",$off);
    if ($comm_pos === false) $comm_pos=$maxx;
    }
    
if ($off>$cmd_pos)  {
    $cmd_pos=strpos($i,"<",$off);
    if ($cmd_pos === false) $cmd_pos=$maxx;
    }

$off++; 

if (($cmd_pos>$off) && ($comm_pos>$off)) {


    $end_text=min($cmd_pos,$comm_pos); /*strpos($i,"<",$off);*/
    /*if ($end_text === false) $end_text=$maxx;*/
    
    $htmltext=substr($i,$off,$end_text-$off);
    if ($htmltext)   htmlparser_text($htmltext);
    $off=$end_text;

    } elseif ($comm_pos<=$off) {
    
    $end_text=@strpos($i,"-->",$off);
    if ($end_text === false) $end_text=$maxx;    

    $htmltext=substr($i,$comm_pos+4,$end_text-$comm_pos-4);
    $htmltext=trim($htmltext);
	    
    if ($htmltext)  htmlparser_comment($htmltext); 
    $off=$end_text+2;		

    } elseif ($cmd_pos<=$off) {
    
    $end_text=strpos($i,">",$off);
    if ($end_text === false) $end_text=$maxx;

    $htmltext=substr($i,$cmd_pos+1,$end_text-$cmd_pos-1);
    $htmltext=trim($htmltext);
    if ($htmltext)  htmlparser_command($htmltext);
    $off=$end_text;
			
    
    } 

   


 } while (1);

}

function dump($variable,$rec) {
foreach ($variable as $key => $x1) {
    
    if (is_array($x1)) dump($x1,$rec."[\"$key\"] ");
    else echo $rec."[\"$key\"]= |$x1|\n";
    
}  

}



function newpar($text) {
global $struct,$output,$par_html;
global $flag_b,$flag_i,$flag_u,$ptext;
global $flag_li,$flag_ul,$parbr;

if ($flag_b) $output.="</b>";
if ($flag_i) $output.="</i>";
if ($flag_u) $output.="</u>";
if ($struct["SUP"]) $output.="</sup>";

if ($flag_li) $output.="</li>";
if ($flag_ul) $output.="</ul>";

$flag_li=0;
$flag_ul=0;

$output.=$par_html;


if (!$parbr) $output.="</p>";    
else if ($struct["QR"] or $struct["QC"]) $output.="</p>";


$output.="$text";

if ($flag_b) $output.="<b>";
if ($flag_i) $output.="<i>";
if ($flag_u) $output.="<u>";
if ($struct["SUP"]) $output.="<sup>";

}

function spush() {
global $stack,$stack_count,$struct,$flag_caps;
global $flag_b,$flag_i,$flag_u;

$struct["CAPS"]=$flag_caps;
$struct["B"]=$flag_b;
$struct["I"]=$flag_i;
$struct["U"]=$flag_u;

$stack[$stack_count++]=$struct;

}

function spop() {
global $stack,$stack_count,$struct,$flag_caps;
global $flag_b,$flag_i,$flag_u;



if ($stack_count==0) return ;
    
$struct=$stack[--$stack_count];

$flag_caps=$struct["CAPS"];
$flag_b=$struct["B"];
$flag_i=$struct["I"];
$flag_u=$struct["U"]; 
    
setparbr(!$struct["SAB"]);
}

function printflag($command,$state) {
global $output;

if ($state) $output.="<$command>";
else $output.="</$command>";
}

function scmp() {
global $stack,$stack_count,$struct,$flag_caps;
global $flag_b,$flag_i,$flag_u;
global $fontleft,$fontright,$fontcenter,$fontjustify;
global $output,$par_html,$ptext;
global $footnote_stack,$footnote_count,$footnote_txt;
                
if ($stack_count==0) return;

$x=$stack[$stack_count-1];

if ($x["FOOTNOTE"]<>$struct["FOOTNOTE"]) {



    $footnote_stack[$footnote_count-1]["TEXT"]=$output;
    
    $struct["CAPS"]=$flag_caps;
    $struct["B"]=$flag_b;
    $struct["I"]=$flag_i;
    $struct["U"]=$flag_u;
    $struct["FOOTNOTE"]=0;

    $footnote_stack[$footnote_count-1]["STRUCT_END"]=$struct;
    
    $output=$footnote_txt;
    $footnote_txt="";
    spop();
    $x=$stack[$stack_count-1];
    $struct["FOOTNOTE"]=0;
    
    }

if ($flag_b<>$x["B"]) printflag("b",$x["B"]);
if ($flag_i<>$x["I"]) printflag("i",$x["I"]);
if ($flag_u<>$x["U"]) printflag("u",$x["U"]);

if ($x["SUP"]<>$struct["SUP"]) printflag("sup",$x["SUP"]);

if (($x["QC"]<>$struct["QC"]) or ($struct["QR"]<>$x["QR"])) { /* change state */
    if ($x["QC"]) newpar("<p align=\"center\">".$fontcenter);
    else if ($x["QR"]) newpar("<p align=\"right\">".$fontright);
    else newpar("$ptext".$fontleft); 
	
    }
    
    
}













function setparbr($x) {
global $ptext,$parbr,$par_is_p;

if ($par_is_p) $x=0;
$parbr=$x;
if ($parbr) $ptext="<br>"; else $ptext="<p>";
}

function rtfpicturesearch() {
global $input,$xmaxrtf;

$rtfimage1=strpos($input,"\\pict ");
$rtfimage2=strpos($input,"\\pict\\");
$rtfimage3=strpos($input,"\\pict{");



if ($rtfimage1==0) $rtfimage1=$xmaxrtf;
if ($rtfimage2==0) $rtfimage2=$xmaxrtf;
if ($rtfimage3==0) $rtfimage3=$xmaxrtf;

$r=min($rtfimage1,$rtfimage2,$rtfimage3);

if ($r==$xmaxrtf) $r=0;
 
return $r;

}

function parse_rtftohtml($input)
{
global $input, $output;

$output=$input;

$pos=strpos($input,"\\fonttbl");
if (!($pos === false)) {
    
    $pos2=strpos($input,"\\info",$pos);
    
    if (!($pos === false)) $output=substr($input,0,$pos).substr($input,$pos2,strlen($input)-$pos2);
}    

/*insertrecord("(@@@@par(.*);})","@@@@par@@1<!--BACKSLASHSEMICOLON-->}")*/


$input=$output;

$pos=strpos($input,"\\par");

if (!($pos === false)) {

    $pos2=strpos($input,";}",$pos);
    
    if (!($pos === false)) $output=substr($input,0,$pos2)."<\02!--BACKSLASHSEMICOLON-->\02".substr($input,$pos2+1,strlen($input)-$pos2-1);
}    


$input=$output;?>
<?
$pattern=array("(\\\\bliptag[0-9]*)","(\\\\blipuid[^}]*})");
$replace=array("\\\\pict "," ");
$output=preg_replace($pattern,$replace,$input);
?>
<?$input=$output;?>
<?
/*
#    This program is free software; you can redistribute it and/or modify
#    it under the terms of the GNU General Public License as published by
#    the Free Software Foundation; either version 2 of the License, or
#    (at your option) any later version.
#
#    This program is distributed in the hope that it will be useful,
#    but WITHOUT ANY WARRANTY; without even the implied warranty of
#    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
#    GNU General Public License for more details.
#
#    You should have received a copy of the GNU General Public License
#    along with this program; if not, write to the Free Software
#    Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
#
#    (C) Martin Mevald, 2002
#    martinmv@penguin.cz
#    http://www.penguin.cz/~martinmv/
*/
$rtfimages=0;


$xmaxrtf=strlen($input)+1000;





$rtfimage=rtfpicturesearch();

while ($rtfimage>0) {

$rtfimages++;

$rtfbin=strpos($input,"\\bin",$rtfimage);
$rtfbrace=strpos($input,"}",$rtfimage);


if ($rtfbrace==0) $rtfbrace=$rtfbin+1;
if ($rtfbin==0) $rtfbin=$rtfbrace+1;

if ($rtfbin<$rtfbrace) {

$rtfbinspace=strpos($input," ",$rtfbin);
$rtfbinlength=substr($input,$rtfbin+4,$rtfbinspace-$rtfbin-4);

$input=substr($input,0,$rtfimage-1).substr($input,$rtfbinspace+$rtfbinlength+1);

} else {

$input=substr($input,0,$rtfimage-1).substr($input,$rtfbrace);


}

$rtfimage=rtfpicturesearch();
}

$version_ext=0; /* 0 = normal , 1 = publication system */

?>
<?
$pattern=array("(&)","(>([^\02]))","(<([^\02]))","([\02\\00]|\\\\uc[0-9]*|\\\\u[^lL0-9][a-zA-Z0-9]*|\\\\-|{\\\\\\*\\\\docvar[ ]*{[^}]*}{[^}]*}}|\\\\fnil [^;]*|\\\\s. [^}]*|\\\\leveltext[^}]*|\\\\levelnumbers[^}]*|\\\\fname[ a-zA-Z0-9]*;}[ a-zA-Z0-9]*;}|{\\\\abilist[^}]*|{\\\\author[^}]*|{\\\\company[^}]*|{\\\\operator[^}]*}|{\\\\title[^}]*|{\\\\\\*\\\\company[^}]*}|\\\\snext[^}]*|\\\\sbasedon[^}]*|\\\\noproof [0-9]*}|\\\\noproof[0-9]*|\\\\fttruetype[^}]*|{\\\\s[0-9]*\\\\[^}]*|<td></td>|<td><!--CR--><!--CR--></td>|<td><!--CR--></td>)","([\\012\\015]|\\\\f.[0-9]* |{\\\\\\*\\\\listtag0})","(\\\\<!--CR-->)","(\\\\line([^a-zA-Z0-9]))","(\\\\\\\\|\\\\'5C)","(\\\\{|\\\\'7[Bb])","(\\\\}|\\\\'7[Dd])","(\\\\;)","(\\\\caps([^a-zA-Z0-9]))","({ })","(\\\\'[Aa]7)","(\\\\'[Ee]3)","(\\\\'9[Cc])","(\\\\'[Ee]6)","(\\\\'85|\205|\\\\'[aA][dD]|\255)","(\\\\'[aA]9|\251)","(\\\\'[aA][eE]|\256)","(\\\\'99|\231)","(\\\\ldblquote[ ]?|\\\\'93|\223)","(\\\\rdblquote[ ]?|\\\\'94|\224)","(\\\\dblquote[ ]?)","(\\\\lquote[ ]?|\\\\'91|\221|\\\\'82|\202)","(\\\\rquote[ ]?|\\\\'92|\222|\\\\'[bB]4|\264)","(\\\\~[ ]?|\\\\'[aA]0|\240|\\\\'[aA]0|)","(\\\\'[aA][bB]|\253)","(\\\\'[bB][bB]|\273)","(\\\\'84|\204)","(\\\\'93|\223)","(\\\\e([mn])dash)","(\\\\'96|\226)","(\\\\'[bB]7|\267|\\\\'[aA]4|\244|\\\\'95|\225)","(\\\\listtext([^a-zA-Z0-9]))","(\\\\'7[cC])","(\\\\'7[eE])","(\\\\'7[fF])","(\\\\'80)","(\\\\'81|\\\\'83|\\\\'88|\\\\'90|\\\\'98)","(\\\\'86)","(\\\\'87)","(\\\\'89)","(\\\\'8[bB])","(\\\\'8[cC])","(\\\\'8[fF])","(\\\\'97)","(\\\\'9[bB])","(\\\\'9[fF])","(\\\\'[aA]1)","(\\\\'[aA]2)","(\\\\'[aA]3)","(\\\\'[aA]5)","(\\\\'[aA]6)","(\\\\'[aA]8)","(\\\\'[aA][aA])","(\\\\'[aA][cC])","(\\\\'[aA][fF])","(\\\\'[bB]0)","(\\\\'[bB]1)","(\\\\'[bB]2)","(\\\\'[bB]3)","(\\\\'[bB]5)","(\\\\'[bB]6)","(\\\\'[bB]8)","(\\\\'[bB]9)","(\\\\'[bB][aA])","(\\\\'[bB][dD])","(\\\\'[bB][fF])","(\\\\'[cC]2)","(\\\\'[cC]3)","(\\\\'[cC]6)","(\\\\'[cC]7)","(\\\\'[cC][aA])","(\\\\'[cC][bB])","(\\\\'[cC][eE])","(\\\\'[dD]0)","(\\\\'[dD]1)","(\\\\'[dD]7)","(\\\\'[dD][eE])","(\\\\'[dD][fF])","(\\\\'[eE]2)","(\\\\'[eE][aA])","(\\\\'[eE][bB])","(\\\\'[eE][eE])","(\\\\'[fF]0)","(\\\\'[fF]1)","(\\\\'[fF]7)","(\\\\'[fF][eE])","(\\\\'[fF][fF])","(\\\\'[eE]7)","(<!--CR-->)","(\\\\u193[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u193 |\\\\u193([^0-9])|\\\\'[cC]1)","(\\\\u196[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u196 |\\\\u196([^0-9])|\\\\'[cC]4)","(\\\\u268[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u268 |\\\\u268([^0-9])|\\\\'[cC]8)","(\\\\u270[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u270 |\\\\u270([^0-9])|\\\\'[cC][fF])","(\\\\u201[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u201 |\\\\u201([^0-9])|\\\\'[cC]9)","(\\\\u282[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u282 |\\\\u282([^0-9])|\\\\'[cC][cC])","(\\\\u205[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u205 |\\\\u205([^0-9])|\\\\'[cC][dD])","(\\\\u313[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u313 |\\\\u313([^0-9])|\\\\'[cC]5)","(\\\\u318[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u318 |\\\\u318([^0-9])|º|\\\\'[bB][cC])","(\\\\u327[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u327 |\\\\u327([^0-9])|\\\\'[dD]2)","(\\\\u211[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u211 |\\\\u211([^0-9])|\\\\'[dD]3)","(\\\\u212[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u212 |\\\\u212([^0-9])|\\\\'[dD]4)","(\\\\u214[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u214 |\\\\u214([^0-9])|\\\\'[dD]6)","(\\\\u336[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u336 |\\\\u336([^0-9])|\\\\'[dD]5)","(\\\\u340[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u340 |\\\\u340([^0-9])|\\\\'[cC]0)","(\\\\u344[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u344 |\\\\u344([^0-9])|\\\\'[dD]8)","(\\\\u352[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u352 |\\\\u352([^0-9])|ä|\\\\'8[aA])","(\\\\u356[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u356 |\\\\u356([^0-9])|ç|\\\\'8[dD])","(\\\\u218[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u218 |\\\\u218([^0-9])|\\\\'[dD][aA])","(\\\\u366[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u366 |\\\\u366([^0-9])|\\\\'[dD]9)","(\\\\u220[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u220 |\\\\u220([^0-9])|\\\\'[dD][cC])","(\\\\u368[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u368 |\\\\u368([^0-9])|\\\\'[dD][bB])","(\\\\u221[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u221 |\\\\u221([^0-9])|\\\\'[dD][dD])","(\\\\u381[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u381 |\\\\u381([^0-9])|é|\\\\'8[eE])","(\\\\u225[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u225 |\\\\u225([^0-9])|\\\\'[eE]1)","(\\\\u228[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u228 |\\\\u228([^0-9])|\\\\'[eE]4)","(\\\\u269[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u269 |\\\\u269([^0-9])|\\\\'[eE]8)","(\\\\u271[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u271 |\\\\u271([^0-9])|\\\\'[eE][fF])","(\\\\u233[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u233 |\\\\u233([^0-9])|\\\\'[eE]9)","(\\\\u283[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u283 |\\\\u283([^0-9])|\\\\'[eE][cC])","(\\\\u237[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u237 |\\\\u237([^0-9])|\\\\'[eE][dD])","(\\\\u314[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u314 |\\\\u314([^0-9])|\\\\'[eE]5)","(\\\\u318[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u318 |\\\\u318([^0-9])|æ|\\\\'[bB][eE])","(\\\\u328[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u328 |\\\\u328([^0-9])|\\\\'[fF]2)","(\\\\u243[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u243 |\\\\u243([^0-9])|\\\\'[fF]3)","(\\\\u244[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u244 |\\\\u244([^0-9])|\\\\'[fF]4)","(\\\\u246[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u246 |\\\\u246([^0-9])|\\\\'[fF]6)","(\\\\u337[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u337 |\\\\u337([^0-9])|\\\\'[fF]5)","(\\\\u341[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u341 |\\\\u341([^0-9])|\\\\'[eE]0)","(\\\\u345[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u345 |\\\\u345([^0-9])|\\\\'[fF]8)","(\\\\u353[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u353 |\\\\u353([^0-9])|ö|\\\\'9[aA])","(\\\\u357[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u357 |\\\\u357([^0-9])|ù|\\\\'9[dD])","(\\\\u250[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u250 |\\\\u250([^0-9])|\\\\'[fF][aA])","(\\\\u367[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u367 |\\\\u367([^0-9])|\\\\'[fF]9)","(\\\\u252[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u252 |\\\\u252([^0-9])|\\\\'[fF][cC])","(\\\\u369[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u369 |\\\\u369([^0-9])|\\\\'[fF][bB])","(\\\\u253[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u253 |\\\\u253([^0-9])|\\\\'[fF][dD])","(\\\\u382[\02]{0,2}\\\\'[0-9a-fA-F][0-9a-fA-F]|\\\\u382 |\\\\u382([^0-9])|û|\\\\'9[eE])","(\02)","(\\\\tab([^a-zA-Z0-9]))","(\\\\super([^a-zA-Z0-9]))","(\\\\super0([^a-zA-Z0-9])|\\\\supernone([^a-zA-Z0-9]))","(\\\\nosupersub([^a-zA-Z0-9]))","(\\\\([bi])  )","(\\\\([bi])0  |\\\\([bi])none  )","(\\\\ul  )","(\\\\ul0  |\\\\ulnone  )","(\\\\([bi]) )","(\\\\([bi])0 |\\\\([bi])none )","(\\\\ul )","(\\\\ul0 |\\\\ulnone )","(\\\\b([^a-zA-Z0-9]))","(\\\\b0([^a-zA-Z0-9]))","(\\\\bnone([^a-zA-Z0-9]))","(\\\\i([^a-zA-Z0-9]))","(\\\\i0([^a-zA-Z0-9]))","(\\\\inone([^a-zA-Z0-9]))","(\\\\ul([^a-zA-Z0-9]))","(\\\\ul0([^a-zA-Z0-9]))","(\\\\ulnone([^a-zA-Z0-9]))","(\\\\plain([^a-zA-Z0-9]))","(\\\\s([ab])[ ]*([0-9]+))","(\\\\footnote([^a-zA-Z0-9]))","(\\\\chftn([^a-zA-Z0-9]))","(\\\\par([^a-zA-Z0-9]))","(\\\\pard([^a-zA-Z0-9]))","(\\\\q([crlj])([^a-zA-Z0-9]))","(\\\\trowd([^a-zA-Z0-9]))","(\\\\cell([^a-zA-Z0-9]))","(\\\\row[ ]?}|\\\\row<!--CR--><!--CR-->}|\\\\row<!--CR-->})","(\\\\row([^a-zA-Z0-9]))","(<td></td>)","(\\\\insrsid[0-9]*  )","(\\\\insrsid[0-9]* )","(\\\\fcharset[0-9]*[^}]*)","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><!--CR--><[^>]*><!--SPACE-->HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><!--CR--><!--SPACE-->HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><[^>]*><!--SPACE-->HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><!--SPACE-->HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<[^>]*><!--SPACE-->HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--SPACE-->HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[^}]*}{[^ ]*[ ]*HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*HYPERLINK[ ]*<!--BACKSLASH-->[lL][ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><!--CR--><[^>]*><!--SPACE-->HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><!--CR--><!--SPACE-->HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><[^>]*><!--SPACE-->HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--CR--><!--SPACE-->HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<[^>]*><!--SPACE-->HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*<!--SPACE-->HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\\\*\\\\fldinst[ ]*{[ ]*HYPERLINK[ ]*\"([^\"]*)\"[ ]*})","(\\\\fldrslt([^}]*}{[^}]*}{[^}]*}))","(\\\\fldrslt([^}]*}{[^}]*}))","(\\\\fldrslt([^}]*))","(\\\\\\*\\\\bkmkstart[ ]*([^}]*)})","(\\\\\\*\\\\bkmend[^}]*})","(\\\\\\*\\\\[^}]*)","(\\\\pnt[^}{<>]*})","(\\\\u([\\-]?[0-9]+)[ ]?)","(\\\\[a-zA-Z0-9][a-zA-Z0-9]*  )","(\\\\[\\*';a-zA-Z0-9\\-\\\\]*[ ]?)","( }{([^\\\\]))","(([\.,\?!])}{ )","(<!--BACKSLASHSEMICOLON-->}{ )","([;]?})","({)","(> , )","(<!--CR--> <!--CR-->)","(<!--BACKSLASHSEMICOLON--> <!--CR-->)","(<!--CR--> )","(> <)","( \\.\\.)","( ([,\\.]))","(<([ibu])> )","(<sup> )","(</sup></b></i></u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\.)","(</sup></b></i></u>\\.)","(</table><table cellpadding='0' cellspacing='0' border='1' align='center' width='90%'>|</table><!--CR--><!--CR--><table cellpadding='0' cellspacing='0' border='1' align='center' width='90%'>|</table><!--CR--><table cellpadding='0' cellspacing='0' border='1' align='center' width='90%'>)","(<!--BACKSLASH-->)","(<!--BRACERIGHT-->)","(<!--BRACELEFT-->)","(<!--BACKSLASHSEMICOLON-->)","(<sup>[ \)]?</sup>)","(<sup>([^<>/]*)</sup>)","(<[/]?sup>)","(\[[ ]*\])","(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'></([uib])>)","(<!--CR-->)","((<b>[^<]*)<b>)","((<i>[^<]*)<i>)","((<u>[^<]*)<u>)","( ([szkv]) )","(</p>)","(<a href='http)","(<a href='ftp)","(http([s]?)://([~a-zA-Z0-9\\._%\\-/:\\?%=+&;]*))","(ftp://([~a-zA-Z0-9\\._%\\-/:\\?%=+\100]*))","(\02)","(\03)","(([-a-zA-Z0-9\\._]*)\100([-a-zA-Z0-9\\._]*))");
$replace=array("&amp<\02!--BACKSLASHSEMICOLON-->\02","&gt<\02!--BACKSLASHSEMICOLON-->\02\\1","&lt<\02!--BACKSLASHSEMICOLON-->\02\\1","","<!--CR-->","<br>","<br>\\1","<!--BACKSLASH-->","<!--BRACERIGHT-->","<!--BRACELEFT-->","<!--BACKSLASHSEMICOLON-->","<!--CAPS-->\\1","  ","ß<!--PARAGRAPH-->","\343","\266","\346","...<!--DOTS--> ","(C)<!--COPYRIGHT-->","(R)<!--REGISTERED-->","(TM)<!--TRADEMARK-->","\"<!--LEFTDOUBLEQUOTE-->","\"<!--RIGHTDOUBLEQUOTE-->","\"<!--DOUBLEQUOTE-->","'<!--LEFTQUOTE-->","`<!--RIGHTQUOTE-->","&nbsp<!--BACKSLASHSEMICOLON-->","&lt<!--BACKSLASHSEMICOLON--><!--LEFTFRENCHQUOTE-->","&gt<!--BACKSLASHSEMICOLON--><!--RIGHTFRENCHQUOTE-->","\"<!--LEFTCROSSOVERQUOTE-->","\"<!--RIGHTCROSSOVERQUOTE-->","-<!--E\\1DASH-->","-<!--ENDASH-->","<ul><li>","<ul><li>\\1","\174","\176","\043","Euro<!--EURO-->","?","+<!--DAGGER-->","++<!--DOUBLEDAGGER-->","promile<!--PROMILE-->","&lt<!--BACKSLASHSEMICOLON--><!--1FQUOTEL-->","\246","\254","-<!--EMDASH-->","&gt<!--BACKSLASHSEMICOLON--><!--1FQUOTER-->","\274","\267","\242","\243","\241","|","\250","\252","-","\257","\260","+-<!--PLUSMINUS-->","\262","\263","u<!--MICRO-->","PI<!--PI-->","\270","\261","\272","\275","\277","\302","\303","\306","\307","\312","\313","\316","\320","\321","\327","\336","\337","\342","\352","\353","\356","\360","\361","\367","\376","\377","Á","\02","¡\\1","ƒ\\1","»\\1","œ\\1","…\\1","Ã\\1","Õ\\1","≈\\1","•\\1","“\\1","”\\1","‘\\1","÷\\1","’\\1","¿\\1","ÿ\\1","©\\1","´\\1","⁄\\1","Ÿ\\1","‹\\1","€\\1","›\\1","Æ\\1","·\\1","‰\\1","Ë\\1","Ô\\1","È\\1","Ï\\1","Ì\\1","Â\\1","µ\\1","Ú\\1","Û\\1","Ù\\1","ˆ\\1","ı\\1","‡\\1","¯\\1","π\\1","ª\\1","˙\\1","˘\\1","¸\\1","˚\\1","˝\\1","æ\\1","<!--CR-->","&nbsp<!--BACKSLASHSEMICOLON-->&nbsp<!--BACKSLASHSEMICOLON-->&nbsp<!--BACKSLASHSEMICOLON-->&nbsp<!--BACKSLASHSEMICOLON-->&nbsp<!--BACKSLASHSEMICOLON--><!--TAB-->\\1","<sup>\\1","</sup>\\1","</sup>\\1","<\\1><!--SPACE-->","</\\1><!--SPACE--><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>","<u><!--SPACE-->","</u><!--SPACE--><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>","<\\1>","</\\1><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>","<u>","</u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>","<b>\\1","</b><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1","</b><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1","<i>\\1","</i><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1","</i><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1","<u>\\1","</u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1","</u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1","<!--ENDCAPS--></sup></b></i></u>\\1","<!--S\\1 \\2 -->","<!--FOOTNOTE-->\\1","<!--CHFTN-->\\1","<!--PAR-->\\1","<!--PARD-->\\1","<!--Q\\1-->\\2","<table cellpadding='0' cellspacing='0' border='1' align='center' width='90%'><td>\\1","</td><td>\\1","</td></table>","</td><tr><td>\\1","","<!--SPACE-->","<!--NONE-->","","<a href='#\\1'>","<a href='#\\1'>","<a href='#\\1'>","<a href='#\\1'>","<a href='#\\1'>","<a href='#\\1'>","<a href='#\\1'>","<a href='#\\1'>","<a href='\\1'>","<a href='\\1'>","<a href='\\1'>","<a href='\\1'>","<a href='\\1'>","<a href='\\1'>","<a href='\\1'>","\\1</a>","\\1</a>","\\1</a>","<a name='\\1'>","</a>","","","<!--\\1-->","<!--SPACE-->",""," }{<!--SPACE-->\\1","\\1}{  ","<!--BACKSLASHSEMICOLON-->}{  ","</sup></b></i></u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'><!--UNGROUP-->","<!--GROUP-->",">, ","<!--SPACE--><!--CR-->","<!--SPACE-->","<!--SPACE-->","><","  ..","\\1","<\\1>","<sup>","</sup></b></i></u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>.","</sup></b></i></u>.","<tr>","\\\\","{","}",";",""," [\\1]","","","</\\1><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>","","\\1","\\1","\\1"," \\1&nbsp;","\n</p>","\02","\03","<a href=\"http\\1://\\2\"><font color='#000000'>\\2</font></a>","<a href=\"ftp://\\1\"><font color='#000000'>\\1</font></a>","<a href='http","<a href='ftp","<a href=\"mailto:\\1\100\\2\"><font color='#000000'>\\1\100\\2</font></a>");
$output=preg_replace($pattern,$replace,$input);
?>
<? do {
    $input=$output;
    $output=preg_replace("(<a href=\"([a-zA-Z]*)://([^&]*)&amp;([^\"]*))","<a href=\"\\1://\\2\02\\3",$input);
    } while ($input!=$output); ?>
<?
$pattern=array("(\02)");
$replace=array("&");
$output=preg_replace($pattern,$replace,$input);
?>
<?$input=$output;?>
<?
/*
#    This program is free software; you can redistribute it and/or modify
#    it under the terms of the GNU General Public License as published by
#    the Free Software Foundation; either version 2 of the License, or
#    (at your option) any later version.
#
#    This program is distributed in the hope that it will be useful,
#    but WITHOUT ANY WARRANTY; without even the implied warranty of
#    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
#    GNU General Public License for more details.
#
#    You should have received a copy of the GNU General Public License
#    along with this program; if not, write to the Free Software
#    Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
#
#    (C) Martin Mevald, 2003, 2004, 2005
#    martinmv@penguin.cz
#    http://www.penguin.cz/~martinmv/
*/

$table_special=0;

$par_html="</font>\n";

$flag_li=0;
$flag_ul=0;


setparbr(1);

$fontcenter="<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>\n";
$fontright="<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\n";
$fontleft="<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\n";
$fontjustify="<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\n";

$footnotecolor1="<font color='#000000'>";
$footnotecolor2="</font>";

$footnote_txt="";
$footnote_count=0;
 
$stack_count=0;



if (substr_count($input,"<table")!=substr_count($input,"</table>")) $table_special=1;

$flag_b=0;
$flag_i=0;
$flag_u=0;

$flag_b_r=0;
$flag_i_r=0;
$flag_u_r=0;


$flag_font=0;
$flag_table=0;
$table_text=0;
$flag_td=0;
$flag_caps=0;
$output="";

/* $fontleft="<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\n"; */
$fontleft0=strtolower("font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'");
$fontfootnote="<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='1'>\n";

/*$special_footnotes=1;*/

$version_ext=0; /* 0 = normal , 1 = publication system */

if (($version_ext<>0) and ($version_ext<>1)) {
	    echo  "<p><H1>version.php - unknown version</H1>";
	    exit;
	    }

$special_footnotes=$version_ext;


$special_footnotes_flag=0;

$flag_image=0;
$flag_image_doc=substr_count($input,"##");


htmlparser($input);

/* footnotes */

$count=0;



/*dump($footnote_stack,"\$footnote_stack ");*/

while ($count<$footnote_count) {
    newpar("$ptext".$fontfootnote);
    $stack[$stack_count++]=$footnote_stack[$count]["STRUCT"];
    $struct["FOOTNOTE"]=0;
    scmp();
    spop();
    $x=$footnote_stack[$count]["TEXT"];
    
    if (!$no_small_footnotes) {
    $x=str_replace("' size='3'>","' size='1'>",$x);
    $x=str_replace("' size='2'>","' size='1'>",$x);
    }
    
    $output.=$x;
    $struct=$footnote_stack[$count]["STRUCT_END"];
    $count++;
}


if ($flag_image) {
				    $output.="</b></i></u></td></table>";
				    if ($flag_b) $output.="<b>";
				    if ($flag_i) $output.="<i>";
				    if ($flag_u) $output.="<u>";
				    
}

$input=$output;
$output="";

$pattern=array("(\[[ ]*\]|<!--NONE-->|<font[^>]*>\n</font>)","((<b>[ ]?[^<]*)<b>)","((<i>[ ]?[^<]*)<i>)","((<u>[ ]?[^<]*)<u>)","(<b>[ ]?(<[^>]*>)</b>)","(<i>[ ]?(<[^>]*>)</i>)","(<u>[ ]?(<[^>]*>)</u>)","(<b>[ ]*</b>)","(<i>[ ]*</i>)","(<u>[ ]*</u>)","(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'></([uib])>)","(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'></([uib])>)","(<i><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>)","(<b><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>)","(<u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>)","(<i><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>)","(<b><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>)","(<u><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>)","(</font>[\n ]*<br><font[^>]*>)");
$replace=array("","\\1","\\1","\\1","\\1","\\1","\\1","","","","</\\1><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>","</\\1><font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'><i>","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'><b>","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'><u>","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'><i>","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'><b>","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'><u>","\n<br>");
$output=preg_replace($pattern,$replace,$input);
?>
<? do {
    $input=$output;
    $output=preg_replace("(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>([\n ]*)<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>)","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>\\1",$input);
    } while ($input!=$output); ?>
<? do {
    $input=$output;
    $output=preg_replace("(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>([\n ]*)<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>)","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>\\1",$input);
    } while ($input!=$output); ?>
<? do {
    $input=$output;
    $output=preg_replace("(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>([\n ]*)<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>)","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>\\1",$input);
    } while ($input!=$output); ?>
<? do {
    $input=$output;
    $output=preg_replace("(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='1'>([\n ]*)<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='1'>)","<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='1'>\\1",$input);
    } while ($input!=$output); ?>
<?
$pattern=array("(</li></ul><br><ul><li>|</li></ul>\n<br>\n<ul><li>)");
$replace=array("</li></ul>\n<ul><li>");
$output=preg_replace($pattern,$replace,$input);
?>
<? do {
    $input=$output;
    $output=preg_replace("(([a-zA-Z0-9])<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'>([a-zA-Z0-9]))","\\1\\2",$input);
    } while ($input!=$output); ?>
<? do {
    $input=$output;
    $output=preg_replace("(([a-zA-Z0-9])<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='3'>([a-zA-Z0-9]))","\\1\\2",$input);
    } while ($input!=$output); ?>
<? do {
    $input=$output;
    $output=preg_replace("(([a-zA-Z0-9])<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='1'>([a-zA-Z0-9]))","\\1\\2",$input);
    } while ($input!=$output); ?>
<?
$pattern=array("(<font face='Verdana, Helvetica CE, Arial CE, Helvetica, Arial' size='2'></font>)","(<font)","(<p>)","(<br>)","(<a>)","(</a>)","(<!--SPACE-->)");
$replace=array("","</font><font","<p>\015\012","<br>\015\012","\015\012<a>","</a>\015\012"," ");
$output=preg_replace($pattern,$replace,$input);

return $output;
}

?>
