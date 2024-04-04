<?php
/**
*    class.Calendar by Jürgen Lang - www.getinspired.at
*   Modifications done by Luki Rustianto for teramedik
*/
class Calendar_JL {
	/** CONFIG **/
		//ID short daynames, monday .. sunday
		var $daynames = array('S','S','R','K','J','S','M');
		// Calendar width in percent or pixels, 0 IF AUTO
		var $intCalWidth = 0;
		// Calendar border
		var $intCalBorder = 0;
		// Calendar color
		var $strCalColor = "#9FA58D";
		// Navigation border
		var $intNavBorder = 0;
		// Navigation color
		var $strNavColor = "#EDEEEA";
		// Main-part border
		var $intMainBorder = 0;
		// Main-part color
		var $strMainColor = "#C9CCBF";
		// Headline color (Mon, Tue, ...)
		var $strHeaderColor = "#DDDFD7";
		// Prepend of selected day
		var $strHighlightDayPrepend	= "<font color=\"red\"><B>";
		// Append of selected day
		var $strHighlightDayAppend = "</B></font>";
		// Empty entry color
		var $strEmptyColor = "#F2F2F2";
		// Color of weekdays
		var $strDayColor = "#ffffff";
		// Color of actual day
		var $strTodayColor = "yellow";
		// Color of weekend days SUN and SAT
		var $strWeekendColor = "#ffeecc";
		// Calendar padding
		var $intDayPadding = 1;
		// Calendar spacing
		var $intDaySpacing = 1;
		
		// Flag to deactivate "future" link : added by Elpidio Latorilla 2003-04-25
		var $deactivate_future=0;
		// future date color
		var $strFutureDayColor='gray';
		
	/* Function to set the activate "future" day : Added by Elpidio Latorilla 2003-04-25 */
	function activateFutureDay(){
		$this->deactivate_future=0;
	}
	/* Function to set the activate "future" day : Added by Elpidio Latorilla 2003-04-25 */
	function deactivateFutureDay(){
		$this->deactivate_future=1;
	}
		

	/** MAIN FUNCTION **/
	function mkCalendar ($intYear = "", $intMonth = "", $intDay = "", $dept_nr=0, $aux='') {
		## Added by luki r 2003-12-24
		if(empty($PHP_SELF)) $PHP_SELF=$thisfile;
		if (!defined('URL_REDIRECT_APPEND')) define('URL_REDIRECT_APPEND','?');
		if (!defined('URL_APPEND')) define('URL_APPEND','?');

    
		$intYear = $intYear ? $intYear : date("Y");
		$intMonth = $intMonth ? $intMonth : date("m");
		//$intDay = $intDay ? $intDay : date("d");
		$intMonthTS = mktime (0, 0, 0, $intMonth, 1, $intYear);
		$intDaysInMonth = date("t", $intMonthTS);
		$intDayMonthStarts = date("w", $intMonthTS);
		
		$nextMonth = sprintf ("%02d", $intMonth + 1);
		if ($nextMonth > 12) {
			$nextMonth = sprintf ("%02d", 1);
			$nextYear = $intYear + 1;
		} else {
			$nextYear = $intYear;
		}
		$prevMonth = sprintf ("%02d", $intMonth - 1);
		if ($prevMonth < 1) {
			$prevMonth = sprintf ("%02d", 12);
			$prevYear = $intYear - 1;
		} else {
			$prevYear = $intYear;
		}
		$calWidth = 0 ? $this -> intCalWidth : "width=\"" . $this -> intCalWidth . "\"";
		$s = "
		<!---
			class.Calendar by Jürgen Lang - www.getinspired.at
		--->
		";
		$s .= "
			<DIV style=\"margin: 10px 20px; margin-left: 0;\">
				
						<TABLE width=\"100%\" class=\"typ1 blut\">
							<FORM name=\"CalOptions\">
							<THEAD>
							<TR>
								<TD align=\"center\" nowrap=\"nowrap\"><INPUT class=\"btn btn-small btn-default\" type=\"button\" value=\" < \" onClick=\"location.href = '$PHP_SELF".URL_REDIRECT_APPEND."&currYear=$prevYear&currMonth=$prevMonth&currDay=$intDay';\" class=\"button\"></TD>
								<TD align=\"center\" nowrap=\"nowrap\">
									<SELECT name=\"currMonth\" style=\"width:60%;\" onChange=\"location.href = '$PHP_SELF".URL_REDIRECT_APPEND."&currYear=' + document.CalOptions.currYear.value + '&currMonth=' + this.value;\">
		";
		for ($m = 1; $m <= 12; $m++) {
			if ($intMonth == $m) {
				$statusMonth = "selected=\"selected\"";
			} else {
				$statusMonth = "";
			}
			$s .= "
										<OPTION value=\"" . sprintf ("%02d", $m) . "\" $statusMonth>" . date ("F", mktime (0, 0, 0, $m, 1, $intYear))
			;
		}
			
		$s .= "						</SELECT>
									<SELECT name=\"currYear\" style=\"width:40%;\" onChange=\"location.href = '$PHP_SELF".URL_REDIRECT_APPEND."&currYear=' + this.value + '&currMonth=' +  + document.CalOptions.currMonth.value;\">
		";
		for ($y = date ("Y") - 6; $y <= date ("Y") + 10; $y++) {
			if ($intYear == $y) {
				$statusYear = "selected=\"selected\"";
			} else {
				$statusYear = "";
			}
			$s .= "
										<OPTION value=\"$y\" $statusYear>$y"
			;
		}
		$s .= "					</TD>
								<TD align=\"center\" nowrap=\"nowrap\"><INPUT class=\"btn btn-small btn-default\" type=\"button\" value=\" > \" onClick=\"location.href = '$PHP_SELF".URL_REDIRECT_APPEND."&currYear=$nextYear&currMonth=$nextMonth&currDay=$intDay';\"></TD>
							</TR>
							</THEAD>
								<input type=\"hidden\" name=\"sid\" value=\"$sid\">
       							<input type=\"hidden\" name=\"lang\" value=\"$lang\">
							</FORM>
						</TABLE>
					</TD>
				</TR>
				<TR>
					<TD>
						<TABLE width=\"100%\" class=\"typ2\">
							<THEAD>
							<TR>
								<TD align=\"center\">".$this->daynames[0]."</TD>
								<TD align=\"center\">".$this->daynames[1]."</TD>
								<TD align=\"center\">".$this->daynames[2]."</TD>
								<TD align=\"center\">".$this->daynames[3]."</TD>
								<TD align=\"center\">".$this->daynames[4]."</TD>
								<TD align=\"center\" bgcolor=\"" . $this -> strWeekendColor . "\"><B>".$this->daynames[5]."</B></TD>
								<TD align=\"center\" bgcolor=\"" . $this -> strWeekendColor . "\"><B>".$this->daynames[6]."</B></TD>
							</TR>
							</THEAD>
							<TBODY>
							<TR>
		";
		// Check if Sunday is first Day of Month
		if ($intDayMonthStarts == 0) {
			$intDayMonthStarts = 7;
		}
		for ($i = 0; $i < $intDayMonthStarts - 1; $i++) {
			$s .= "
								<TD align=\"center\" bgcolor=\"" . $this -> strEmptyColor . "\">&nbsp;</TD>
			";
		}
		for ($i = 1; $i <= $intDaysInMonth; $i++) {
			$i = sprintf ("%02d", $i);
			$intWeekDay++;
			$intCurrMonthTS = mktime (0, 0, 0, $intMonth, $i, $intYear);
			// Current Day
			if ($intYear . "-" . $intMonth . "-" . $i == date("Y-m-d")) {
				$currBGColor = $this -> strTodayColor;
			// Saturday || Sunday
			} else if (date ("w", $intCurrMonthTS) == 0 || date ("w", $intCurrMonthTS) == 6) {
				$currBGColor = $this -> strWeekendColor;
			// Normal Day
			} else {
				$currBGColor = $this -> strDayColor;
			}
			// Highlight selected Day
			if ($intDay == $i) {
				$DayPrepend = $this -> strHighlightDayPrepend;
				$DayAppend = $this -> strHighlightDayAppend;
			} else {
				$DayPrepend = "";
				$DayAppend = "";
			}
			// Write Day
/*			echo "
								<TD align=\"center\" bgcolor=\"$currBGColor\"><font size=1 face=\"verdana,arial\"><A href=\"$PHP_SELF".URL_APPEND."&currYear=$intYear&currMonth=$intMonth&currDay=$i\">$DayPrepend$i$DayAppend</A></font></TD>
			";
*/			
			/* Modified by Elpidio Latorilla 2003-04-25 for the future day activation/deactivation */
			if($this->deactivate_future&&("$intYear-$intMonth-$i">date('Y-m-d'))){
				$s .= "
								<TD align=\"center\" bgcolor=\"$currBGColor\"><font size=1 face=\"verdana,arial\" color=\"$this->strFutureDayColor\">$DayPrepend$i$DayAppend</font></TD>
				";
			}else{ 
				$s .= "
								<TD align=\"center\" bgcolor=\"$currBGColor\"><font size=1 face=\"verdana,arial\"><A href=\"$PHP_SELF".URL_APPEND."&currYear=$intYear&currMonth=$intMonth&currDay=$i&dept_nr=$dept_nr&aux=$aux\">$DayPrepend$i$DayAppend</A></font></TD>
				";
			}
			
			if (date ("w", $intCurrMonthTS) == 0 && $i < $intDaysInMonth) {
				$intWeekDay = 0;
				$s .= "
							</TR>
							<TR>
				";
			} else if (date ("w", $intCurrMonthTS) == 0 && $i == $intDaysInMonth) {
				$intWeekDay = 0;
				$s .= "
							</TR>
				";
			} else if ($i == $intDaysInMonth) {
				for ($d = 0; $d < 7 - $intWeekDay; $d++) {
					$s .= "
								<TD align=\"center\" bgcolor=\"" . $this -> strEmptyColor . "\"><font size=1 face=\"verdana,arial\">&nbsp;</font></TD>
					";
				}
				$s .= "
							</TR>
				";
			}
		}
		$s .= "
							</TBODY>
						</TABLE>
			</DIV>
		";

    return $s;
	}
}

/** CREATE CALENDAR OBJECT **/
//$Calendar = new Calendar;
/** WRITE CALENDAR **/
//$Calendar -> mkCalendar ($currYear, $currMonth, $currDay);
?>
