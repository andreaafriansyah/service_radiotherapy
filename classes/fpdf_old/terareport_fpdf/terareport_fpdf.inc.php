<?php
/**
  *@author Luki R (luki@terakorp.com)
  * based on anonymous script
  * Creating simple 'list type' report easily
  * modified to confirms KAS framework
*/

define('FPDF_FONTPATH',dirname(__FILE__).'/../font/');

class dummy_field
{
  var $name;
  var $type;
  var $max_length;
  function dummy_field($name,$type='I',$max_length=-1)
  {
    $this->name=$name;
    $this->type=$type;
    $this->max_length=$max_length;
  }
}

class terareport_fpdf extends FPDF 
{

  var $tablewidths;
  var $headerset;
  var $footerset;
  
  var $db;
  var $result;
  var $auto_numcol; //array to mark cols that have auto number
  var $more_titles = array();
  var $addy;

  function terareport_fpdf($db,$orientation='P',$unit='pt',$papersize='A4')
  {
    $this->db = $db;
    parent::fpdf($orientation,$unit,$papersize);
  }

function _beginpage($orientation) {/*{{{*/
    $this->page++;
    if(!$this->pages[$this->page]) // solved the problem of overwriting a page, if it already exists
        $this->pages[$this->page]='';
    $this->state=2;
    $this->x=$this->lMargin;
    $this->y=$this->tMargin;
    $this->lasth=0;
    $this->FontFamily='';
    //Page orientation
    if(!$orientation)
        $orientation=$this->DefOrientation;
    else
    {
        $orientation=strtoupper($orientation{0});
        if($orientation!=$this->DefOrientation)
            $this->OrientationChanges[$this->page]=true;
    }
    if($orientation!=$this->CurOrientation)
    {
        //Change orientation
        if($orientation=='P')
        {
            $this->wPt=$this->fwPt;
            $this->hPt=$this->fhPt;
            $this->w=$this->fw;
            $this->h=$this->fh;
        }
        else
        {
            $this->wPt=$this->fhPt;
            $this->hPt=$this->fwPt;
            $this->w=$this->fh;
            $this->h=$this->fw;
        }
        $this->PageBreakTrigger=$this->h-$this->bMargin;
        $this->CurOrientation=$orientation;
    }
}/*}}}*/

function Header()/*{{{*/
{
    global $maxY;
    if(!$this->headerset[$this->page]) 
    {

        foreach($this->tablewidths as $width) 
        {
            $fullwidth += $width;
        }

        $this->SetY(($this->tMargin) - ($this->FontSizePt/$this->k)*2);
        $this->cellFontSize = $this->FontSizePt ;
        $this->SetFont('Arial','',( ( $this->titleFontSize) ? $this->titleFontSize : $this->FontSizePt ));
        $this->Cell(0,$this->FontSizePt,$this->titleText,0,1,'C');

        $addy = 0;
        foreach ($this->more_titles as $kk => $vv)
        {
          $this->Cell(0,$this->FontSizePt,$vv['titleText'],0,1, $vv['align']);
          $addy += $this->FontSizePt;
        }

        $l = ($this->lMargin);
        $this->SetFont('Arial','',$this->cellFontSize);
        foreach($this->colTitles as $col => $txt) 
        {
            $this->SetXY($l,($this->tMargin + $addy));
            $this->MultiCell($this->tablewidths[$col], $this->FontSizePt,$txt);
            $l += $this->tablewidths[$col] ;
            $maxY = ($maxY < $this->getY()) ? $this->getY() : $maxY ;
        }
        $this->SetXY($this->lMargin,$this->tMargin + $addy);
        $this->setFillColor(200,200,200);
        $l = ($this->lMargin);
        foreach($this->colTitles as $col => $txt) 
        {
            $this->SetXY($l,$this->tMargin + $addy);
            $this->cell($this->tablewidths[$col],$maxY-($this->tMargin) - $addy,'',1,0,'L',1);
            $this->SetXY($l,$this->tMargin + $addy);
            $this->MultiCell($this->tablewidths[$col],$this->FontSizePt,$txt,0,'C');
            $l += $this->tablewidths[$col];
        }
        $this->setFillColor(255,255,255);
        // set headerset
        $this->headerset[$this->page] = 1;
    }

    $this->SetY($maxY);
    $this->addy = $addy;
}/*}}}*/

function DynHeader()/*{{{*/
{
    global $maxY;
    $yy = $this->getY();


        foreach($this->tablewidths as $width) 
        {
            $fullwidth += $width;
        }
        $this->SetY($yy - ($this->FontSizePt/$this->k)*2);
        $this->cellFontSize = $this->FontSizePt ;
        $this->SetFont('Arial','',( ( $this->titleFontSize) ? $this->titleFontSize : $this->FontSizePt ));
        $this->Cell(0,$this->FontSizePt,$this->titleText,0,1,'C');

        $addy = 0;
        foreach ($this->more_titles as $kk => $vv)
        {
          $this->Cell(0,$this->FontSizePt,$vv['titleText'],0,1, $vv['align']);
          $addy += $this->FontSizePt;
        }
        
        
        $l = ($this->lMargin);
        $this->SetFont('Arial','',$this->cellFontSize);
        foreach($this->colTitles as $col => $txt) 
        {
            $this->SetXY($l,$yy);
            $this->MultiCell($this->tablewidths[$col], $this->FontSizePt,$txt);
            $l += $this->tablewidths[$col] ;
            $maxY = ($maxY < $this->getY()) ? $this->getY() : $maxY ;
        }
        $this->SetXY($this->lMargin,$yy);
        $this->setFillColor(200,200,200);
        $l = ($this->lMargin);
        foreach($this->colTitles as $col => $txt) 
        {
            $this->SetXY($l,$yy);
            $this->cell($this->tablewidths[$col],$maxY-($yy),'',1,0,'L',1);
            $this->SetXY($l,$yy);
            $this->MultiCell($this->tablewidths[$col],$this->FontSizePt,$txt,0,'C');
            $l += $this->tablewidths[$col];
        }
        $this->setFillColor(255,255,255);
        // set headerset
        $this->headerset[$this->page] = 1;

    $this->SetY($maxY);
    $maxY = 0;
    $this->addy = $addy;
}/*}}}*/

function Footer() {/*{{{*/
    // Check if footer for this page already exists
    if(!$this->footerset[$this->page]) {
        $this->SetY(-15);
        //Page number
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
        // set footerset
        $this->footerset[$this->page] = 1;
    }
}/*}}}*/

  function morepagestable($lineheight=8)/*{{{*/
  {
    // some things to set and 'remember'
    $l = $this->lMargin;
    $startheight = $h = $this->GetY();
    $startpage = $currpage = $this->page;

    // calculate the whole width
    foreach($this->tablewidths as $width) {
        $fullwidth += $width;
    }

    // Now let's start to write the table
    $row = 0;
    $num = 0;

    //if its an DB result object ...
    if (is_object($this->result))
    {
    while(!$this->result->EOF) 
    {
        $data = $this->result->fields;
        $this->page = $currpage;
        // write the horizontal borders
        $this->Line($l,$h,$fullwidth+$l,$h);
        //for auto num
        $num++;
        // write the content and remember the height of the highest col
        foreach($data as $col => $txt) 
        {
          if (is_array($this->auto_numcol))
          {
            if (isset($this->auto_numcol[$col])) $txt = $num;
          }
            $this->page = $currpage;
            $this->SetXY($l,$h);
            $this->MultiCell($this->tablewidths[$col],$lineheight,$txt,0,$this->colAlign[$col]);

            $l += $this->tablewidths[$col];

            if($tmpheight[$row.'-'.$this->page] < $this->GetY()) {
                $tmpheight[$row.'-'.$this->page] = $this->GetY();
            }
            if($this->page > $maxpage)
                $maxpage = $this->page;
            unset($data[$col]);
        }
        // get the height we were in the last used page
        $h = $tmpheight[$row.'-'.$maxpage];
        // set the "pointer" to the left margin
        $l = $this->lMargin;
        // set the $currpage to the last page
        $currpage = $maxpage;
        unset($datas[$row]);
        $row++ ;
        $this->result->moveNext();
    }
    }
    elseif (is_array($this->result))
    {
      foreach ($this->result['data'] as $_k=>$data)
      {
        $this->page = $currpage;
        // write the horizontal borders
        $this->Line($l,$h,$fullwidth+$l,$h);
        //for auto num
        $num++;
        // write the content and remember the height of the highest col
        foreach($data as $col => $txt) 
        {
          if (is_array($this->auto_numcol))
          {
            if (isset($this->auto_numcol[$col])) $txt = $num;
          }
            $this->page = $currpage;
            $this->SetXY($l,$h);
            $this->MultiCell($this->tablewidths[$col],$lineheight,$txt,0,$this->colAlign[$col]);

            $l += $this->tablewidths[$col];

            if($tmpheight[$row.'-'.$this->page] < $this->GetY()) {
                $tmpheight[$row.'-'.$this->page] = $this->GetY();
            }
            if($this->page > $maxpage)
                $maxpage = $this->page;
            unset($data[$col]);
        }
        // get the height we were in the last used page
        $h = $tmpheight[$row.'-'.$maxpage];
        // set the "pointer" to the left margin
        $l = $this->lMargin;
        // set the $currpage to the last page
        $currpage = $maxpage;
        unset($datas[$row]);
        $row++ ;
      }
    }
    // draw the borders
    // we start adding a horizontal line on the last page
    $this->page = $maxpage;
    $this->Line($l,$h,$fullwidth+$l,$h);
    // now we start at the top of the document and walk down
    for($i = $startpage; $i <= $maxpage; $i++) {
        $this->page = $i;
        $l = $this->lMargin;
        $t = ($i == $startpage) ? $startheight : ($this->tMargin + $this->addy);
        //$t = ($i == $startpage) ? $startheight : $this->tMargin;
        $lh = ($i == $maxpage) ? $h : $this->h-$this->bMargin;
        $this->Line($l,$t,$l,$lh);
        foreach($this->tablewidths as $width) {
            $l += $width;
            $this->Line($l,$t,$l,$lh);
        }
    }
    // set it to the last page, if not it'll cause some problems
    $this->page = $maxpage;
}/*}}}*/

  function query($query)/*{{{*/
  {
    $this->db->setFetchMode(ADODB_FETCH_NUM);
    $this->result = $this->db->Execute($query);
    $this->numFields = $this->result->FieldCount();
  }/*}}}*/

  function report($query,$dump=false,$attr=array())/*{{{*/
  {

    foreach($attr as $key=>$val)
    {
        $this->$key = $val ;
    }

    if ($query != '')
      $this->query($query);

    // if column widths not set
    if(!isset($this->tablewidths))
    {

        // starting col width
        $this->sColWidth = (($this->w-$this->lMargin-$this->rMargin))/$this->numFields;

        // loop through results header and set initial col widths/ titles/ alignment
        // if a col title is less than the starting col width / reduce that column size
        for($i=0;$i<$this->numFields;$i++)
        {
          if (is_object($this->result))
            $f = $this->result->fetchField($i);
          else
            $f = $this->result['fetchField'][$i];
          
            $stringWidth = $this->getstringwidth($f->name) + 6 ;
            if( ($stringWidth) < $this->sColWidth)
            {
                $colFits[$i] = $stringWidth ;
                // set any column titles less than the start width to the column title width
            }
            $this->colTitles[$i] = $f->name;
            switch ($f->type)
            {
                case 'I':
                case 'N':
                    $this->colAlign[$i] = 'R';
                    break;
                default:
                    $this->colAlign[$i] = 'L';
            }
        }

        // loop through the data, any column whose contents is bigger that the col size is
        // resized
        while(!$this->result->EOF)
        {
            foreach($colFits as $key=>$val){
                $stringWidth = $this->getstringwidth($this->result->fields[$key]) + 6 ;
                if( ($stringWidth) > $this->sColWidth )
                {
                    // any col where row is bigger than the start width is now discarded
                    unset($colFits[$key]);
                }else
                {
                    // if text is not bigger than the current column width setting enlarge the column
                    if( ($stringWidth) > $val ){
                        $colFits[$key] = ($stringWidth) ;
                    }
                }
            }
            $this->result->moveNext();
        }

        foreach($colFits as $key=>$val){
            // set fitted columns to smallest size
            $this->tablewidths[$key] = $val;
            // to work out how much (if any) space has been freed up
            $totAlreadyFitted += $val;
        }

        $surplus = (sizeof($colFits)*$this->sColWidth) - ($totAlreadyFitted);
        for($i=0;$i<$this->numFields;$i++){
            if(!in_array($i,array_keys($colFits))){
                $this->tablewidths[$i] = $this->sColWidth + ($surplus/(($this->numFields)-sizeof ($colFits)));
            }
        }

        ksort($this->tablewidths);

        if($dump)/*{{{*/
        {
            Header('Content-type: text/plain');
            for($i=0;$i<$this->numFields;$i++)
            {
                $f = $this->result->fetchField($i);
                if(strlen($f->name)>$flength){
                    $flength = strlen($f->name);
                }
            }
            switch($this->k){
                case 72/25.4:
                    $unit = 'millimeters';
                    break;
                case 72/2.54:
                    $unit = 'centimeters';
                    break;
                case 72:
                    $unit = 'inches';
                    break;
                default:
                    $unit = 'points';
            }
            print "All measurements in $unit\n\n";
            for($i=0;$i<$this->numFields;$i++)
            {
                $f = $this->result->fetchField($i);
                printf("%-{$flength}s : %-10s : %10f\n",
                    $f->name,
                    $f->type,
                    $this->tablewidths[$i] );
            }
            print "\n\n";
            print "\$pdf->tablewidths=\n\tarray(\n\t\t";
            for($i=0;$i<$this->numFields;$i++){
                $f = $this->result->fetchField($i);
                ($i<($this->numFields-1)) ?
                print $this->tablewidths[$i].", /* ".$f->name." */\n\t\t":
                print $this->tablewidths[$i]." /* ".$f->name." */\n\t\t";
            }
            print "\n\t);\n";
            exit;
        }/*}}}*/

    } 
    else 
    { // end of if tablewidths not defined

        for($i=0;$i<$this->numFields;$i++){

          if (is_object($this->result))
            $f = $this->result->fetchField($i);
          else
            $f = $this->result['fetchField'][$i];
          
            $this->colTitles[$i] = $f->name ;
            switch ($f->type){
                case 'N':
                case 'I':
                    $this->colAlign[$i] = 'R';
                    break;
                default:
                    $this->colAlign[$i] = 'L';
            }
        }
    }

    if (is_object($this->result))
      $this->result->moveFirst();
    $this->Open();
    $this->setY($this->tMargin);
    $this->AddPage();
  }/*}}}*/

  function run()
  {
    $this->morepagestable($this->FontSizePt);
  }

}
/*
$pdf = new terareport_fpdf($db,'P','pt','A4');
$pdf->SetFont('Arial','',9);
$pdf->AliasNbPages();
// This is the title of the Report generated.
$attr=array('titleFontSize'=>12,'titleText'=>'MySQL Report generation using FPDF');
// This is your query. It should be a 'SELECT' query.
// Reports are run over 'SELECT' querires generally.
//luki test
$pdf->tablewidths = array(100,200,200);
$pdf->report("SELECT description,resolution,history FROM bugs",false,$attr);
$pdf->run();
$pdf->output();
*/
?>
