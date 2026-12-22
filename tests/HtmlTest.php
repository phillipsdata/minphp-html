<?php
namespace Minphp\Html\Tests;

use PHPUnit_Framework_TestCase;
use Minphp\Html\Html;

/**
 * @coversDefaultClass \Minphp\Html\Html
 */
class HtmlTest extends PHPUnit_Framework_TestCase
{
    public function testConstruct()
    {
        $this->assertInstanceOf('\Minphp\Html\Html', $this->getHtml());
    }

    /**
     * @covers ::isUtf8
     * @dataProvider isUtf8DataProvider
     */
    public function testIsUtf8($string, $result)
    {
        $html = $this->getHtml();

        $this->assertEquals($result, $html->isUtf8($string));
    }

    /**
     * Data Provider for ::testIsUtf8
     */
    public function isUtf8DataProvider()
    {
        return array(
            array('', true),
            array('abc', true),
            array('123', true),
            array('test string here', true),
            array(123, true),
            array(null, true),
            array('\xe2\x80\x80', true),
            array('áéóú', true),
            array(chr(0x00), true),
            array('�', true),
            array(pack('l', 1), true),
            array(pack('l', -1), false), // byte 1 starts 1xxxx.. instead of 0xxxx..
            array(utf8_encode(pack('l', -1)), true), // byte 1 starts 1xxxx.. instead of 0xxxx, but UTF-8 encoding works
            array(pack('L', 123456), false),
            array(pack('LLLL', 0, 1, 2, 3), true),
            array(pack('LLLL', 0, -1, 2, 3), false), // byte 1 is valid, but byte 2 starts 11xxxx.. instead of 10xxxx...
            array(pack('LLLL', 0, 1, -2, 3), false), // byte 1 and 2 are valid, byte 3 is not
            array(pack('LLLL', 0, 1, 2, -3), false), // bytes 1-3 are valid, byte 4 is not
            array(pack('LLLLLL', 1, 1, 1, 1, 1, 1), true), // 6 valid bytes
            array(pack('LLLLLL', 1, 1, 1, 1, -1, 1), false), // bytes 1-4 are valid, byte 5 is not
            array(pack('LLLLLL', 1, 1, 1, 1, 1, -1), false), // bytes 1-5 are valid, byte 6 is not
            array(utf8_encode(pack('LLLLLL', 1, 1, 1, 1, 1, -1)), true), // UTF-8 encoded invalid byte sequence is valid
        );
    }

    /**
     * @covers ::hyperlink
     * @covers ::hyperlinkText
     * @dataProvider hyperlinkDataProvider
     */
    public function testHyperlink($content, $result)
    {
        $this->assertSame($result, $this->getHtml()->hyperlink($content));
    }

    /**
     * Data Provider for ::testHyperlink
     */
    public function hyperlinkDataProvider()
    {
        $html = $this->getHtml();
        $payload = 'x.wwwa.b.cc/onmouseover=alert`1`//@y.com';
        $email = '<a href="mailto:joe@example.com">joe@example.com</a>';
        $url = '<a href="http://example.com" target="_blank">http://example.com</a>';
        $www = '<a href="http://www.example.com" target="_blank">www.example.com</a>';
        $path = 'https://example.com/a/b.html?x=1&amp;y=2#top';

        return array(
            array(null, ''),
            array('', ''),
            array('No links here.', 'No links here.'),
            array('joe@example.com', $email),
            array('Email joe@example.com.', 'Email ' . $email . '.'),
            array('http://example.com', $url),
            array('www.example.com', $www),
            array($path, '<a href="' . $path . '" target="_blank">' . $path . '</a>'),
            array('Visit http://example.com.', 'Visit ' . $url . '.'),
            array('(http://example.com), or www.example.com!', '(' . $url . '), or ' . $www . '!'),
            array("joe@example.com http://example.com\nwww.example.com", $email . ' ' . $url . "\n" . $www),
            array(array('a' => 'joe@example.com', 'b' => null), array('a' => $email, 'b' => '')),
            // Generated links are not searched for other links
            array($payload, '<a href="mailto:' . $payload . '">' . $payload . '</a>'),
            array($html->safe($payload), '<a href="mailto:' . $payload . '">' . $payload . '</a>'),
            array('joe@www.example.com', '<a href="mailto:joe@www.example.com">joe@www.example.com</a>'),
            array('www.example.com:joe@example.com', $www . ':' . $email),
            array('joe@example.com:www.example.com', $email . ':www.example.com'),
            array(
                'http://example.com/www.example.com',
                '<a href="http://example.com/www.example.com" target="_blank">http://example.com/www.example.com</a>'
            ),
        );
    }

    /**
     * @return Html
     */
    private function getHtml()
    {
        return new Html();
    }
}
