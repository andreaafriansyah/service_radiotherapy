<?php

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

/**
 * Sub kelas untuk menangani pekerjaan kasir.
 *
 * @author 				: sarkodan <developer7@gmail.com>
 * @date_creation : 2008-11-28
 */
class company_disc extends kasir
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'company_disc';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    /**
     * GMTID untuk biaya administrasi rawat inap (hard code).
     *
     * @var int
     * @access protected
     */
    // }}}
    // {{{ Constructor

    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function company_disc(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("company_disc: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("company_disc: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    /**
     * Controller for command using $_GET['cmd'].
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_view_flow($base);
        }
    }
    // }}}
		
		function sub_discount_page($base) /*{{{*/
		{
			$tpl = $base->_get_tpl('company_discount_page.html');
			$regpid = $this->get_var('regpid');
			$row = $this->get_var('row');
			
			$ins_pay_type = $base->dbgetone("SELECT ins_pay_type FROM regpatient WHERE regpid = ".$regpid);
			
			// COMBO disc type
			$sql = "SELECT 'Normal/No Disc)' AS disc_text,'n' AS disc_id
							UNION ALL
							SELECT 'Disc. Dr.' AS disc_text,'f' AS disc_id
							UNION ALL
							SELECT 'Sales RS' AS disc_text,'s' AS disc_id
							UNION ALL
							SELECT 'Disc. All' AS disc_text,'d' AS disc_id";
			$rs = $base->dbQuery($sql);
			$disc_type = $rs->getMenu2('disctype','disctype',false,false,0,"id=\"disctype\" class=\"textbox\" onChange=\"initDisc()\" ");
			$tpl->assign(array(
				'COMPANY_DISC_TITLE'	=> $base->getLang('Discount page'),
				'ITEM'					=> $base->getLang('ITEM'),
				'TOTAL_AMOUNT'			=> $base->getLang('TOTAL AMOUNT'),
				'DISC_TYPE'				=> $base->getLang('DISC TYPE'),
				'DISCOUNT'				=> $base->getLang('DISCOUNT'),
				'TOTAL_AFTER_DISC'		=> $base->getLang('TOTAL AFTER DISC'),
				'PAYABLE'				=> $base->getLang('PAYABLE'),
				'GUARANTEED'			=> $base->getLang('GUARANTEED'),
				'CHARGE2PX'				=> $base->getLang('CHARGE TO PATIENT'),
				'SHARES'				=> $base->getLang('SHARES'),
				'COST_DOC'				=> $base->getLang('COST DOCTOR'),
				'SALES_RS'				=> $base->getLang('SALES RS'),
				'TAX'					=> $base->getLang('TAX'),
				'CURR_NO'				=> $row,
				'READONLYGUARENTEED'	=> ($ins_pay_type==1) ? 'readonly style=" background-color:#CCCCCC;"' : '',
				'INS_PAY_TYPE'			=> $ins_pay_type,
				'VDISC_TYPE'			=> $disc_type,
				'VTOTAL_AFTER_DISC'		=> '',
				'VDISCOUNTPERSEN'		=> '',
			));
			$this->tpl = $tpl;
		} /*}}}*/

}
?>
