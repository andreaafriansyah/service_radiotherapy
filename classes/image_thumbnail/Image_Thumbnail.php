<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker: */
/*{{{*/
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (C) 2004  Firman Wandayandi                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
// | This LICENSE is in the BSD license style.                            |
// | http://www.opensource.org/licenses/bsd-license.php                   |
// |                                                                      |
// | Redistribution and use in source and binary forms, with or without   |
// | modification, are permitted provided that the following conditions   |
// | are met:                                                             |
// |                                                                      |
// |   Redistributions of source code must retain the above copyright     |
// |   notice, this list of conditions and the following disclaimer.      |
// |                                                                      |
// |   Redistributions in binary form must reproduce the above            |
// |   copyright notice, this list of conditions and the following        |
// |   disclaimer in the documentation and/or other materials provided    |
// |   with the distribution.                                             |
// |                                                                      |
// |   Neither the name of Firman Wandayandi nor the names of             |
// |   contributors may be used to endorse or promote products derived    |
// |   from this software without specific prior written permission.      |
// |                                                                      |
// | THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS  |
// | "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT    |
// | LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS    |
// | FOR A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE       |
// | COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT,  |
// | INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, |
// | BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES;     |
// | LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER     |
// | CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT   |
// | LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN    |
// | ANY WAY OUT OF THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE      |
// | POSSIBILITY OF SUCH DAMAGE.                                          |
// +----------------------------------------------------------------------+
// | Authors: Mark <mark@teckis.com>                                      |
// |          Firman Wandayandi <firman@php.net>                          |
// +----------------------------------------------------------------------+
//
// $Id: Thumbnail.php,v 1.1 2004/12/08 23:29:09 firman Exp $

/**
 * This file contains Image_Thumbnail class.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @author Mark <mark@teckis.com>
 * @package OrangEnigmA_Image
 * @category Images
 * @license http://www.opensource.org/licenses/bsd-license.php
 *          BSD Lisence
 */

/**
 * Class for generating image thumbnail.
 *
 * @author Mark <mark@teckis.com>
 * @author Firman Wandayandi <firman@php.net>
 * @package OrangEnigmA_Image
 *//*}}}*/
class Image_Thumbnail
{
    // {{{ Properties

    /**
     * Options.
     *
     * @var array
     * @access protected
     */
    var $options = array(
        'jpeg_quality'  => 75
    );

    /**
     * Thumbnail maximum width.
     *
     * @var int
     * @access private
     */
    var $_maxWidth = 0;

    /**
     * Thumbnail maximum height.
     *
     * @var int
     * @access private
     */
    var $_maxHeight = 0;

    /**
     * Original image resource handle.
     *
     * @var resource
     * @access private
     */
    var $_imgHandle = null;

    /**
     * Thumbnail image resource handle.
     *
     * @var resource
     * @access private
     */
    var $_newImgHandle = null;

    // }}}
    // {{{ Constructor

    /**
     * PHP4 compatible contructor.
     *
     * @param int $max_w Thumbnail maximum width.
     * @param int $max_h Thumbnail maximum height.
     *
     * @access public
     */
    function thumbnail($max_w, $max_h)
    {
        $this->__construct($max_w, $max_h);
    }

    /**
     * PHP5 compatible contructor.
     *
     * @param int $max_w Thumbnail maximum width.
     * @param int $max_h Thumbnail maximum height.
     *
     * @access public
     */
    function __construct($max_w, $max_h)
    {
        $this->_maxWidth  = $max_w;
        $this->_maxHeight = $max_h;
    }

    // }}}
    // {{{ setOptions()

    /**
     * Set the option(s).
     *
     * Set a single option or multiple options.
     *
     * @param mixed $option A string with option name as value for
     *                      single option or An associative array contains
     *                      options array('<option>' => <value>) for multiple
     *                      options.
     * @param mixed $value (optional) Option value. Require when $option is
     *                                string (single option mode).
     *
     * @return bool|PEAR_Error TRUE on succeed or PEAR_Error on failure.
     * @access public
     */
    function setOptions($option, $value = null)
    {
        if (is_array($option)) {
            foreach ($option as $key => $val) {
                $err = $this->setOptions($key, $val);
            }
        } elseif (is_string($option)) {
            if (isset($this->options[$option])) {
                if (gettype($this->options[$option]) == gettype($value)) {
                    $this->options[$option] = $value;
                } else {
                    return PEAR::raiseError('Type mismatch for option ' .
                                           "'$option' value");
                }
            }
        }
        return true;
    }

    // }}}
    // {{{ getOptions()

    /**
     * Get option(s).
     *
     * @param string $option (optional) Option name. If null given return all
     *                                  options.
     *
     * @return mixed|PEAR_Error Value of option or PEAR_Error on failure.
     */
    function getOptions($option = null) {
        if ($option === null) {
            return $this->options;
        }

        if (!isset($this->options[$option])) {
            return PEAR::raiseError("Unknown option '$option'");
        }

        return $this->options[$option];
    }

    // }}}
    // {{{ setInput()

    /**
     * Set input.
     *
     * @param string $input Filename or image data.
     * @param string $type Input type, $input is filename use 'file' as value,
     *                     if $input is a string of image data use 'string'
     *                     as value.
     *
     * @return bool|PEAR_Error TRUE on succeed or PEAR_Error on failure.
     * @access public
     */
    function setInput($input, $type = 'file')
    {
        if ($type == 'file') {
            $res =& Image_Thumbnail::createImageFromFile($input);
        } else {
            $res =& Image_Thumbnail::createImageFromString($input);
        }

        if ($res === false) {
            return PEAR::raiseError('Failed to create image resource');
        }

        $this->_imgHandle =& $res;

        return true;
    }

    // }}}
    // {{{ create()

    /**
     * Create the thumbnail.
     *
     * @return bool|PEAR_Error TRUE on succeed or PEAR_Error on failure.
     * @access public
     */
    function create()
    {
        if (!is_resource($this->_imgHandle) &&
            get_resource_type($this->_imgHandle) != 'gd')
        {
            return PEAR::raiseError('Invalid image resource, unable to create thumbnail');
        }

        $width = imagesx($this->_imgHandle);
        $height = imagesy($this->_imgHandle);

        if ($width <= $this->_maxWidth && $height <= $this->_maxHeight) {
            $this->_newImgHandle =& $this->_imgHandle;
            return;
        }

        $scaleW = ($width / $this->_maxWidth);
        $scaleH = ($height / $this->_maxHeight);
        $newWidth = ($scaleW > $scaleH) ? $this->_maxWidth :
                                          round($width / $scaleH);
        $newHeight = ($scaleW > $scaleH) ? round($height / $scaleW) :
                                           $this->_maxHeight;

        $this->_newImgHandle = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($this->_newImgHandle, $this->_imgHandle,
                           0, 0, 0, 0, $newWidth, $newHeight,
                           $width, $height);
        return true;
    }

    // }}}
    // {{{ getNewImageSize()

    /**
     * Get new size of generated thumbnail image.
     *
     * @return array An array contain 0 and 1 keys, 0 is width and 1 is height.
     * @access public
     */
    function getNewImageSize()
    {
        return array(
            imagesx($this->_newImgHandle),
            imagesy($this->_newImgHandle)
        );
    }

    // }}}
    // {{{ createImageFromString()

    /**
     * Create the image resource handle from string.
     *
     * @param string $data Image data.
     *
     * @return resource|boll Resource image on succeed or FALSE on failure.
     * @access public
     * @static
     */
    function &createImageFromString($data)
    {
        return imagecreatefromstring($data);
    }

    // }}}
    // {{{ createImageFromFile()

    /**
     * Create GD image resource from file (JPEG, PNG, WBMP and XBM support).
     *
     * @param string $filename
     *
     * @return mixed GD image resource on success, PEAR_Error on failure.
     * @access private
     */
    function &createImageFromFile($filename)
    {
        // determine image format
        list( , , $imgType) = getimagesize($filename);

        switch ($imgType) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($filename);
                break;
            case IMAGETYPE_PNG:
                return imagecreatefrompng($filename);
                break;
            case IMAGETYPE_WBMP:
                return imagecreatefromwbmp($filename);
                break;
            case IMAGETYPE_GIF:
                return imagecreatefromgif($filename);
                break;
            case IMAGETYPE_XBM:
                return imagecreatefromxbm($filename);
                break;
        }

        return false;
    }

    // }}}
    // {{{ save()

    /**
     * Save the thumbnail image to file.
     *
     * @param string $filename Filename.
     * @param int $type (optional) Image type contant.
     *
     * @return bool|PEAR_Error TRUE on succeed or PEAR_Error on failure.
     * @access public
     */
    function save($filename, $type = IMAGETYPE_PNG)
    {
        return Image_Thumbnail::outputImage(
                $this->_newImgHandle, $filename, $type,
                $this->options['jpeg_quality']);
    }

    // }}}
    // {{{ display()

    /**
     * Display the thumbnail image on browser.
     *
     * @param int $type (optional) Image type contant.
     *
     * @return bool|PEAR_Error TRUE on succeed or PEAR_Error on failure.
     * @access public
     */
    function display($type = IMAGETYPE_PNG)
    {
        if (!headers_sent()) {
            header('Content-Type: ' . image_type_to_mime_type($type));
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s \G\M\T'));
        } else {
            return PEAR::raiseError('Headers have already been sent. Could not display image.');
        }

        return Image_Thumbnail::outputImage(
                 $this->_newImgHandle, null, $type);
    }

    // }}}
    // {{{ outputImage()

    /**
     * Output the image to file or browser.
     *
     * @param resource $handle Image resource handle.
     * @param string $filename (optional) Filename, use 'null' if via browser.
     * @param int $type (optional) Image type contant.
     * @param int $jpeg_quality (optional) JPEG image quality.
     *
     * @return bool|PEAR_Error TRUE on succeed or PEAR_Error on failure.
     * @access public
     * @static
     */
    function outputImage(&$handle, $filename = null, $type = IMAGETYPE_PNG,
                        $jpeg_quality = 75)
    {
        switch ($type) {
            case IMAGETYPE_PNG:
                $function = 'imagepng';
                imagealphablending($handle, false);
                imagesavealpha($handle, true);
                break;
            case IMAGETYPE_JPEG:
                $function = 'imagejpeg';
                break;
            case IMAGETYPE_GIF:
                $function = 'imagegif';
                break;
            case IMAGETYPE_WBMP:
                $function = 'imagewbmp';
                break;
        }

        $track_errors = ini_get('track_errors');
        ini_set('track_errors', true);

        if ($filename !== null) {
            if ($function == 'imagejpeg') {
                $res = $function($handle, $filename, $jpeg_quality);
            } else {
                $res = $function($handle, $filename);
            }
        } else {
            if ($function == 'imagejpeg') {
                $res = $function($handle, '', $jpeg_quality);
            } else {
                $res = $function($handle);
            }
        }

        if ($res === false) {
            return PEAR::raiseError($php_errormsg);
        }

        ini_set('track_errors', $track_errors);
        return true;
    }

    // }}}
}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
