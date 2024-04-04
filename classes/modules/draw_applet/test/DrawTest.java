/*
 */

import java.awt.event.*;
import java.awt.*;
import java.awt.geom.*;
import java.applet.*;

import java.util.Vector;

public class DrawTest extends Applet/*{{{*/
{
    DrawPanel panel;
    DrawControls controls;
    Image baseImage = null;

    public String getData()
    {
      return panel.getData();
    }

    public void changeImage(String imgfile)
    {
      baseImage = getImage(getDocumentBase(), imgfile);
      panel.setImage(baseImage);
      panel.repaint();
    }

    public void init() 
    {
      baseImage = getImage(getDocumentBase(), getParameter("img"));
	setLayout(new BorderLayout());
	panel = new DrawPanel();
  panel.setImage(baseImage);
        controls = new DrawControls(panel);
  panel.tft = controls.tft;
	add("Center", panel);
	add("South",controls);
  
    }

    public void destroy() {
        remove(panel);
        remove(controls);
    }

    public static void main(String args[]) {
	Frame f = new Frame("DrawTest");
	DrawTest drawTest = new DrawTest();
	drawTest.init();
	drawTest.start();

	f.add("Center", drawTest);
	f.setSize(300, 300);
	f.show();
    }
    public String getAppletInfo() {
        return "A simple drawing program.";
    }
}/*}}}*/

class DrawPanel extends Panel implements MouseListener, MouseMotionListener /*{{{*/
{
    public static final int LINES = 0;
    public static final int POINTS = 1;
    public static final int CIRCLE = 2;
    public static final int TEXTS = 3;
    int	   mode = LINES;
    Vector lines = new Vector();
    Vector colors = new Vector();
    Vector tipe = new Vector();
    Vector teks = new Vector();
    int x1,y1;
    int x2,y2;
    Image baseImage;
    boolean udah = false;
    Object elm=null;
    Object ecm=null;
    Object etm=null;
    Object esm=null;
    TextField tft;

    public void setImage(Image img)
    {
      baseImage = img;
    }
    public int Undo()
    {
      int s = lines.size();
      if (s>0)
      {
        s--;
        elm = lines.lastElement();
        ecm = colors.lastElement();
        etm = tipe.lastElement();
        esm = teks.lastElement();
        lines.removeElementAt(s);
        colors.removeElementAt(s);
        tipe.removeElementAt(s);
        teks.removeElementAt(s);
        repaint();
      }
      return s;
    }
    public void Redo()
    {
      if (elm != null)
      {
        lines.addElement(elm);
        colors.addElement(ecm);
        tipe.addElement(etm);
        teks.addElement(esm);
        elm = null;
        ecm = null;
        etm = null;
        esm = null;
        repaint();
      }
    }

    public void Clear()
    {

      int n = Undo();
      while (n > 0)
      {
        n = Undo();
      }

/*
        lines.clear();
        colors.clear();
        tipe.clear();
        teks.clear();
        repaint();
*/        
    }



    public DrawPanel() {
	setBackground(Color.white);
	addMouseMotionListener(this);
	addMouseListener(this);
    }

    public void setDrawMode(int mode) {
	switch (mode) {
	  case LINES:
	  case POINTS:
    case CIRCLE:
    case TEXTS:
	    this.mode = mode;
	    break;
	  default:
	    throw new IllegalArgumentException();
	}
    }


    public void mouseDragged(MouseEvent e) {
        e.consume();
        switch (mode) {
            case LINES:
            case CIRCLE:
                x2 = e.getX();
                y2 = e.getY();
                break;
            case TEXTS:
                x1 = e.getX();
                y1 = e.getY();
                x2 = x1;
                y2 = y1;
                break;
            case POINTS:
            default:
                colors.addElement(getForeground());
                lines.addElement(new Rectangle(x1, y1, e.getX(), e.getY()));
                tipe.addElement(""+DrawPanel.POINTS);
                teks.addElement("");
                x1 = e.getX();
                y1 = e.getY();
                break;
        }
        repaint();
    }

    public void mouseMoved(MouseEvent e) {
    }

    public void mousePressed(MouseEvent e) {
        e.consume();
        switch (mode) {
            case LINES:
            case CIRCLE:
            case TEXTS:
                x1 = e.getX();
                y1 = e.getY();
                x2 = -1;
                break;
            case POINTS:
            default:
                colors.addElement(getForeground());
                lines.addElement(new Rectangle(e.getX(), e.getY(), -1, -1));
                tipe.addElement(""+DrawPanel.POINTS);
                teks.addElement("");
                x1 = e.getX();
                y1 = e.getY();
                repaint();
                break;
        }
    }

    public void mouseReleased(MouseEvent e) {
        e.consume();
        switch (mode) {
            case LINES:
                colors.addElement(getForeground());
                lines.addElement(new Rectangle(x1, y1, e.getX(), e.getY()));
                tipe.addElement(""+DrawPanel.LINES);
                teks.addElement("");
                x2 = -1;
                break;
            case CIRCLE:
                colors.addElement(getForeground());
                lines.addElement(new Rectangle(x1, y1, e.getX(), e.getY()));
                tipe.addElement(""+DrawPanel.CIRCLE);
                teks.addElement("");
                x2 = -1;
                break;
            case TEXTS:
                String isi = tft.getText().replace('|',' ').replace(':',' ').replace(';',' ');
                colors.addElement(getForeground());
                lines.addElement(new Point(x1,y1));
                tipe.addElement(""+DrawPanel.TEXTS);
                teks.addElement(isi);
                x2 = -1;
                break;
            case POINTS:
            default:
                break;
        }
        repaint();
    }

    public void mouseEntered(MouseEvent e) {
    }

    public void mouseExited(MouseEvent e) {
    }

    public void mouseClicked(MouseEvent e) {
    }

    public String getData()
    {
      int np = lines.size();
      String ret = "";
    	for (int i=0; i < np; i++) 
      {
        int _tipe = Integer.parseInt((String)tipe.elementAt(i));
        if (_tipe != TEXTS)
        {
  	      Rectangle p = (Rectangle)lines.elementAt(i);
          ret += "-1:" + ((Color)colors.elementAt(i)).getRed() + ","+((Color)colors.elementAt(i)).getGreen() + ","+((Color)colors.elementAt(i)).getBlue() + ";";
  	      if (p.width != -1) 
          {
            ret += ((String)tipe.elementAt(i)) +":" + p.x +","+ p.y +","+ p.width +","+ p.height + ";";
    	    } 
          else 
          {
            ret += ((String)tipe.elementAt(i)) +":" + p.x +","+ p.y +","+ p.x +","+ p.y + ";";
    	    }
    	  }
        else
        {
          Point p = (Point)lines.elementAt(i);
          ret += ((String)tipe.elementAt(i)) +":"+ p.x+","+p.y+"|"+((String)teks.elementAt(i))+";";
        }
      }
      return ret;
    }

    public void paint(Graphics g) 
    {
      if (baseImage != null)
      {
        g.drawImage(baseImage, 0, 0, this);
      }
      
    	int np = lines.size();

    	/* draw the current lines */
    	g.setColor(getForeground());
    	for (int i=0; i < np; i++) 
      {
    	    g.setColor((Color)colors.elementAt(i));
          String _tipe = (String)tipe.elementAt(i);
          if ((_tipe == (""+DrawPanel.LINES)) || (_tipe == (""+DrawPanel.POINTS)))
          {
	          Rectangle p = (Rectangle)lines.elementAt(i);
  	        if (p.width != -1) 
            {
          		g.drawLine(p.x, p.y, p.width, p.height);
    	      } 
            else 
            {
        		  g.drawLine(p.x, p.y, p.x, p.y);
      	    }
          }
          else if (_tipe == (""+DrawPanel.CIRCLE))
          {
	          Rectangle p = (Rectangle)lines.elementAt(i);
            drawCircle(g,p.x, p.y, p.width, p.height);
          }
          else if (_tipe == (""+DrawPanel.TEXTS))
          {
            Point p = (Point)lines.elementAt(i);
            g.drawString((String)teks.elementAt(i),p.x,p.y);
          }
    	}
    	if (mode == LINES) 
      {
	        g.setColor(getForeground());
    	    if (x2 != -1) 
          {
                g.drawLine(x1, y1, x2, y2);
    	    }
    	}
      else if (mode == CIRCLE)
      {
	        g.setColor(getForeground());
    	    if (x2 != -1) 
          {
            drawCircle(g,x1, y1, x2, y2);
          }
      }
    }

    private void drawCircle(Graphics g,int x1,int y1, int x2, int y2)
    {
      int x3 = Math.abs((x2-x1));
      int y3 = Math.abs((y2-y1));
      int rad = (int)Math.sqrt((x3*x3)+(y3*y3));
      g.drawArc(x1,y1,rad,rad,0,360);
    }

}/*}}}*/


class DrawControls extends Panel implements ItemListener,ActionListener /*{{{*/
{
    DrawPanel target;

    Button btnUndo;
    Button btnRedo;
    Button btnClear;
    protected TextField tft;

    public DrawControls(DrawPanel target) {
	this.target = target;
  Font f = new Font("SansSerif",Font.PLAIN,8);
	setLayout(new FlowLayout());
	setBackground(Color.lightGray);
	target.setForeground(Color.red);
	CheckboxGroup group = new CheckboxGroup();
	Checkbox b;
	add(b = new Checkbox(null, group, false));
	b.addItemListener(this);
	b.setForeground(Color.red);
	add(b = new Checkbox(null, group, false));
	b.addItemListener(this);
	b.setForeground(Color.green);
	//add(b = new Checkbox(null, group, false));
	//b.addItemListener(this);
	//b.setForeground(Color.blue);
	//add(b = new Checkbox(null, group, false));
	//b.addItemListener(this);
	//b.setForeground(Color.pink);
	//add(b = new Checkbox(null, group, false));
	//b.addItemListener(this);
	//b.setForeground(Color.orange);
	add(b = new Checkbox(null, group, true));
	b.addItemListener(this);
	b.setForeground(Color.black);
	target.setForeground(b.getForeground());
	Choice shapes = new Choice();
	shapes.addItemListener(this);
  shapes.setFont(f);
	shapes.addItem("Garis");
	shapes.addItem("Titik");
	shapes.addItem("Lingkaran");
	shapes.addItem("Teks");
	shapes.setBackground(Color.lightGray);
	add(shapes);

  
  btnUndo = new Button("undo");
  btnUndo.setActionCommand("cmdundo");
  btnUndo.addActionListener(this);
  btnUndo.setFont(f);
  add(btnUndo);
  
  btnRedo = new Button("redo");
  btnRedo.setActionCommand("cmdredo");
  btnRedo.addActionListener(this);
  btnRedo.setFont(f);
  add(btnRedo);
  
  btnClear = new Button("clear");
  btnClear.setActionCommand("cmdclear");
  btnClear.addActionListener(this);
  btnClear.setFont(f);
  add(btnClear);

  tft = new TextField("",20);
  tft.setFont(f);
  add(tft);
  //Button x = new Button("hmm");
  //add(x);
    }

    public void actionPerformed(ActionEvent e)
    {
      if (e.getActionCommand() == "cmdundo")
      {
        target.Undo();
      }
      else if (e.getActionCommand() == "cmdredo")
      {
        target.Redo();
      }
      else if (e.getActionCommand() == "cmdclear")
      {
        target.Clear();
      }
    }


    public void paint(Graphics g) {
	Rectangle r = getBounds();
	g.setColor(Color.lightGray);
	g.draw3DRect(0, 0, r.width, r.height, false);

        int n = getComponentCount();
        for(int i=0; i<n; i++) {
            Component comp = getComponent(i);
            if (comp instanceof Checkbox) {
                Point loc = comp.getLocation();
                Dimension d = comp.getSize();
                g.setColor(comp.getForeground());
                g.drawRect(loc.x-1, loc.y-1, d.width+1, d.height+1);
            }
        }
    }

  public void itemStateChanged(ItemEvent e) {
    if (e.getSource() instanceof Checkbox) {
      target.setForeground(((Component)e.getSource()).getForeground());
    } else if (e.getSource() instanceof Choice) {
      String choice = (String) e.getItem();
      if (choice.equals("Garis")) {
	target.setDrawMode(DrawPanel.LINES);
      } else if (choice.equals("Titik")) {
	target.setDrawMode(DrawPanel.POINTS);
      } else if (choice.equals("Lingkaran")) {
	target.setDrawMode(DrawPanel.CIRCLE);
      } else if (choice.equals("Teks")) {
	target.setDrawMode(DrawPanel.TEXTS);
      }
    }
  }
}/*}}}*/




