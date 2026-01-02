DECLARE
  mybahppercent NUMERIC;
  myjppercent NUMERIC;
  myotherpercent NUMERIC;
  ppn NUMERIC;
  cek_ranap BOOLEAN;
  cek_dept NUMERIC;
  
BEGIN
  
	IF OLD.discount <> NEW.discount THEN
    	IF (NEW.potongan + NEW.amount + NEW.discount) = 0 THEN
        	NEW.kso = NEW.kso_orig;
        ELSE 
	        NEW.kso = NEW.kso_orig  * (1 - (NEW.discount / (NEW.potongan + NEW.amount + NEW.discount)));
        END IF;
    END IF;

	-- perhitungan hanya jika ada perubahan discount
	IF NEW.sales_rs <> OLD.sales_rs AND NEW.discount <> OLD.discount THEN
		/*IF OLD.sales_rs_orig = 0 THEN
        	OLD.sales_rs_orig = 1;
        END IF;*/
		mybahppercent = OLD.sales_bahp_orig/OLD.sales_rs_orig;
		NEW.sales_bahp = mybahppercent * NEW.sales_rs;
        
		myjppercent = OLD.cost_jp_orig/OLD.sales_rs_orig;
		NEW.cost_jp = myjppercent * NEW.sales_rs;
    
		myotherpercent = OLD.cost_other_orig/OLD.sales_rs_orig;
		NEW.cost_other = myotherpercent * NEW.sales_rs;
        
		--RAISE EXCEPTION 'joko % : % , % ', NEW.description, NEW.sales_bahp , NEW.cost_jp, NEW.cost_other;    
	END IF;
    
    -- FT-151299-penyesuaian_jurnal_ppn_rawat_jalan_saat_merger_bill 
    IF OLD.regpid <> NEW.regpid AND NEW.from_regpid IS NOT NULL AND NEW.bpid IS NULL THEN
    	IF NEW.bphid IN (16,29,30,40) THEN 
        	SELECT INTO cek_dept current_dept_nr FROM regpatient WHERE regpid = NEW.from_regpid;
        	SELECT INTO cek_ranap is_inpatient FROM regpatient WHERE regpid = NEW.from_regpid;            
            IF cek_ranap IS TRUE OR cek_dept = 18 THEN 
            	SELECT INTO ppn persenip FROM mst_barang WHERE mbid = NEW.base_id LIMIT 1;
            ELSE 
            	SELECT INTO ppn persenop FROM mst_barang WHERE mbid = NEW.base_id LIMIT 1;
            END IF;
            NEW.amount_tax := ppn;
        END IF;
    END IF;
    
    RETURN NEW;
    
END;
