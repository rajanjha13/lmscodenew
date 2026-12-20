<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Db_model extends CI_Model {

	function __Construct(){ 		 # create constructor 
		$this->load->database();		 # load the database
		$this->setCode();
	} 

	private function _normalize_video_batch_queries($table, &$where, &$like, &$where1 = null, &$likes = null) {
		// Apply to multi-batch tables (videos, books, notes, old papers, homeworks)
		$is_homework = (strpos($table, 'homeworks') !== false);
		if (!$is_homework &&
			strpos($table, 'video_lectures') === false && 
			strpos($table, 'book_pdf') === false && 
			strpos($table, 'notes_pdf') === false && 
			strpos($table, 'old_paper_pdf') === false) {
			return;
		}

		$default_col = $is_homework ? 'homeworks.batch_id' : 'batch';
		$match_keys = array(
			'batch', 'video_lectures.batch', 'book_pdf.batch', 'notes_pdf.batch', 'old_paper_pdf.batch',
			'batch_id', 'homeworks.batch_id'
		);

		$get_sql = function($batch_id, $col) {
			$batch_id = trim((string)$batch_id, '"[] ');
			if ($batch_id === '') return '';
			$batch_esc = $this->db->escape($batch_id);
			$batch_like_esc1 = $this->db->escape('%"'.$batch_id.'"%');
			$batch_like_esc2 = $this->db->escape('%['.$batch_id.',%');
			$batch_like_esc3 = $this->db->escape('%,'.$batch_id.',%');
			$batch_like_esc4 = $this->db->escape('%,'.$batch_id.']%');
			$batch_like_esc5 = $this->db->escape('%['.$batch_id.']%');
			$csv_sql = ctype_digit($batch_id) ? " OR FIND_IN_SET(" . (int)$batch_id . ", $col) > 0" : '';
			return "($col = $batch_esc OR $col LIKE $batch_like_esc1 OR $col LIKE $batch_like_esc2 OR $col LIKE $batch_like_esc3 OR $col LIKE $batch_like_esc4 OR $col LIKE $batch_like_esc5$csv_sql)";
		};

		$resolve_col = function($key) use ($is_homework, $default_col) {
			$k = trim((string)$key);
			if (strpos($k, '.') !== false) return $k;
			return $is_homework ? $default_col : $k;
		};

		// 1. Process array $where
		if (is_array($where)) {
			foreach ($where as $k => $v) {
				if (in_array(trim($k), $match_keys, true)) {
					$sql = $get_sql($v, $resolve_col($k));
					if ($sql !== '') {
						$this->db->where($sql, NULL, FALSE);
					}
					unset($where[$k]);
				}
			}
		}

		// 2. Process array $where1 (used in countAll)
		if (is_array($where1)) {
			foreach ($where1 as $k => $v) {
				if (in_array(trim($k), $match_keys, true)) {
					$sql = $get_sql($v, $resolve_col($k));
					if ($sql !== '') {
						$this->db->where($sql, NULL, FALSE);
					}
					unset($where1[$k]);
				}
			}
		}

		// 3. Process $like (in select_data, this is array('col1,col2', 'val1,val2'))
		if (is_array($like) && count($like) >= 2) {
			$keys = explode(',', $like[0]);
			$vals = explode(',', $like[1]);
			$new_keys = array();
			$new_vals = array();
			for ($i = 0; $i < count($keys); $i++) {
				$k = trim($keys[$i]);
				$v = isset($vals[$i]) ? $vals[$i] : '';
				if (in_array($k, $match_keys, true)) {
					$sql = $get_sql($v, $resolve_col($k));
					if ($sql !== '') {
						$this->db->where($sql, NULL, FALSE);
					}
				} else {
					$new_keys[] = $k;
					$new_vals[] = $v;
				}
			}
			if (empty($new_keys)) {
				$like = "";
			} else {
				$like = array(implode(',', $new_keys), implode(',', $new_vals));
			}
		}

		// 4. Process $likes (in countAll, this is array('col1,col2', 'val1,val2'))
		if (is_array($likes) && count($likes) >= 2) {
			$keys = explode(',', $likes[0]);
			$vals = explode(',', $likes[1]);
			$new_keys = array();
			$new_vals = array();
			for ($i = 0; $i < count($keys); $i++) {
				$k = trim($keys[$i]);
				$v = isset($vals[$i]) ? $vals[$i] : '';
				if (in_array($k, $match_keys, true)) {
					$sql = $get_sql($v, $resolve_col($k));
					if ($sql !== '') {
						$this->db->where($sql, NULL, FALSE);
					}
				} else {
					$new_keys[] = $k;
					$new_vals[] = $v;
				}
			}
			if (empty($new_keys)) {
				$likes = "";
			} else {
				$likes = array(implode(',', $new_keys), implode(',', $new_vals));
			}
		}
	} 
	
	# function for select data from database , with condition , limit , order , like and join clause
	function select_data($field , $table , $where = '' , $limit = '' , $order = '' , $like = '' , $join_array = '' , $group = '', $or_like = '',$where_in =''){ 
		$this->_normalize_video_batch_queries($table, $where, $like);
		$this->db->select($field);
		$this->db->from($table);
		if($where != ""){ 
			$this->db->where($where);
		}
	    if($where_in !='' ){
           
           $this->db->where_in($where_in[0],explode(',',$where_in[1]));
        }
		if($join_array != ''){
			if(in_array('multiple',$join_array)){
				foreach($join_array['1'] as $joinArray){
					$this->db->join($joinArray[0], $joinArray[1]);
				}
			}else{
				$this->db->join($join_array[0], $join_array[1]);
			}
		}
		
		if($order != ""){
			$this->db->order_by($order['0'] , $order['1']);
		}
		
		if($group != ""){
			$this->db->group_by($group);
		}
		
		if($limit != ""){
			if(is_array($limit) && count($limit)>1){
				$this->db->limit($limit['0'] , $limit['1']);
			}else{
				$this->db->limit($limit);
			}
			
		}
		
		if($like != ""){
			$like_key = explode(',',$like['0']);
			$like_data = explode(',',$like['1']);
			for($i='0'; $i<count($like_key); $i++){
				if($like_data[$i] != ''){
					$this->db->like($like_key[$i] , $like_data[$i]);
				}
			} 
		}

		if($or_like != ""){
			if(is_array($or_like)){
				foreach($or_like as $like){
					$this->db->or_like($like[0] , $like[1]);
				}
			}
		}

		$q = $this->db->get();
		if (!$q) {
			log_message('error', 'Db_model::select_data query failed: ' . $this->db->error()['message']);
			return array();
		}
		return $q->result_array();
	}
	
	# function for insert data in database  
	function insert_data($table , $data){
		
		$this->db->insert($table , $this->security->xss_clean($data));
		return $this->db->insert_id();
		die();
	}
	# function for insert question data in database  
	function insert_data_question($table , $data){
		
		$this->db->insert($table , $data);
		return $this->db->insert_id();
		die();
	}
	
	# function for delete data from database 
	function delete_data($table , $condition , $limit=''){
	
		if($limit!=''){
		   $this->db->limit($limit);
		}
		
		return $this->db->delete($table,$condition);
		die();
	}
	
	function delete_data_order($table , $condition , $limit='' , $order=''){
	
		if($limit!=''){
			if(is_array($limit)){
				$this->db->limit($limit['0'] , $limit['1']);
			}else{
				 $this->db->limit($limit);	
			}
		  
		}
		
		if($order != ""){
			$this->db->order_by($order['0'] , $order['1']);
		}
		
		return $this->db->delete($table,$condition);
		die();
	}
	
	# function for update data in database 
	function update_data($table , $data , $condition){
		
		$this->db->where($condition);
		return $this->db->update($table,$this->security->xss_clean($data));
		die();
	}
	# function for update data in database with limit
	function update_data_limit($table , $data , $condition , $limit = NULL){
	
		$this->db->where($condition);
		$this->db->limit($limit);
		return $this->db->update($table,$this->security->xss_clean($data));
		die();
	}
	
	# function for update question data in database with limit
	function update_data_limit_question($table , $data , $condition , $limit = NULL){
		$this->db->where($condition);
		$this->db->limit($limit);
		return $this->db->update($table,$data);
		die();
	}
	
	# function for update data in database 
	function update_data_join($table , $data , $condition , $join_array = ''){
		$this->db->where($condition);
		if($join_array != ''){
			if(in_array('multiple',$join_array)){
				foreach($join_array['1'] as $joinArray){
					$this->db->join($joinArray[0], $joinArray[1]);
				}
			}else{
				$this->db->join($join_array[0], $join_array[1]);
			}
		}
		return $this->db->update($table,$this->security->xss_clean($data));
		die();
	}
	
	
	# function for call the aggregate function like as 'SUM' , 'COUNT' etc 
	function aggregate_data($table , $field_nm , $function , $where = NULL , $join_array = NULL){
		$this->db->select("$function($field_nm) AS MyFun");
        $this->db->from($table);
		if($where != ''){
			 $this->db->where($where);
		}
		
		if($join_array != ''){
			if(in_array('multiple',$join_array)){
				foreach($join_array['1'] as $joinArray){
					$this->db->join($joinArray[0], $joinArray[1]);
				}
			}else{
				$this->db->join($join_array[0], $join_array[1]);
			}
		}
		
        $query1 = $this->db->get();
		
        if($query1->num_rows() > 0){ 
			$res = $query1->row_array();
			return $res['MyFun'];													
        }else{
			return array();
		}  
		die();  
	}
	
	function check_hit($table,$query){
		$this->db->select('id');
		$this->db->from('check_query_hit');
		$table = explode(' ', $table)[0];
		$checkCond = array('hit_at' => date('Y-m-d H:i') , 'table' => $table , 'query' => $query);
		$this->db->where($checkCond);
		$check = $this->db->get()->result_array();
		
		if(empty($check)){
			$checkCond['check_count'] = 1;
			$this->db->insert('check_query_hit' ,  $checkCond);
			$this->db->insert_id();
		}else{
			$chkId = (int) $check[0]['id'];
			$this->db->query('UPDATE check_query_hit SET check_count = check_count + 1 WHERE id = ?', array($chkId));
		}
	}
	
	function select_track($field , $table , $where = '' , $wherein = array()){
		$this->db->select($field);
		$this->db->from($table);
		if($where != "")
			$this->db->where($where);
		if(!empty($wherein))
			$this->db->where_in($wherein[0],explode(',',$wherein[1]));
		
		$q = $this->db->get();
		if (!$q) {
			log_message('error', 'Db_model::select_track query failed: ' . $this->db->error()['message']);
			return array();
		}
		return $q->result_array();
	}

	function select_in_array($field='', $table='', $where='', $whereArr='', $whereArrColmn='', $like='', $join_array='', $group=''){
		$this->_normalize_video_batch_queries($table, $where, $like);
		$this->db->select($field);
		$this->db->from($table);
		if($where != ""){ 
			$this->db->where($where);
		}
		if($whereArr != ""){ 
			$this->db->where_in($whereArrColmn,$whereArr);
		}
		
		if($group != ""){
			$this->db->group_by($group);
		}
		
		if($like != ""){
			$like_key = explode(',',$like['0']);
			$like_data = explode(',',$like['1']);
			for($i='0'; $i<count($like_key); $i++){
				if($like_data[$i] != ''){
					$this->db->like($like_key[$i] , $like_data[$i]);
				}
			} 
		}	
		$q = $this->db->get();
		if (!$q) {
			log_message('error', 'Db_model::select_in_array query failed: ' . $this->db->error()['message']);
			return array();
		}
		return $q->result_array();
	}
	
	# function for run custom query  
	function custom_query($query){
		return $this->db->query($query);
	}
	
	# function for run custom select query  
	function custom_slect_query($query, $binds = false){
		$q = ($binds !== false) ? $this->db->query($query, $binds) : $this->db->query($query);
		if (!$q) {
			log_message('error', 'Db_model::custom_slect_query failed: ' . $this->db->error()['message']);
			return array();
		}
		return $q->result_array();
	}

	public function countAll($tbl_name,$where='',$like='',$where1='',$likes='',$join_array='',$group='',$or_like='',$where_in=''){
		$this->_normalize_video_batch_queries($tbl_name, $where, $like, $where1, $likes);
        $this->db->from($tbl_name);
        if($where !=''){
            $this->db->where($where);
        }
        if($like!=''){
            $this->db->or_like($like);
        }
		
        if($where1!=''){
            $this->db->where($where1);
        }
        if($where_in !='' ){
           
           $this->db->where_in($where_in[0],explode(',',$where_in[1]));
        }
        
		
		
		if($likes != ""){
			$like_key = explode(',',$likes['0']);
			$like_data = explode(',',$likes['1']);
			for($i='0'; $i<count($like_key); $i++){
				if($like_data[$i] != ''){
					$this->db->like($like_key[$i] , $like_data[$i]);
				}
			} 
		}

		if($or_like != ""){
			if(is_array($or_like)){
				foreach($or_like as $like){
					$this->db->or_like($like[0] , $like[1]);
				}
			}
		}

		if($join_array != ''){
			if(in_array('multiple',$join_array)){
				foreach($join_array['1'] as $joinArray){
					
					if(isset($joinArray[2])){
						$this->db->join($joinArray[0], $joinArray[1] , $joinArray[2]);
					}else{
						$this->db->join($joinArray[0], $joinArray[1]);
					}
					
				}
			}else{
				if(isset($join_array[2])){
					$this->db->join($join_array[0], $join_array[1] , $join_array[2]);
				}else{
					$this->db->join($join_array[0], $join_array[1]);
				}
				
			}
		}
		if($group != ""){
			$this->db->group_by($group);
		}
        return $this->db->count_all_results();
		die();
	}
	
	function update_with_increment($table , $column , $condition,$plusminus,$limit = NULL){
		//$this->check_hit($table , 'update');
		$this->db->where($condition);
		if($plusminus == 'plus'){
			$this->db->set($column, $column.'+1', FALSE);
		}else{
			$this->db->set($column, $column.'-1', FALSE);
		}
		$this->db->limit($limit);
		return $this->db->update($table);
		die();
	}
	function setCode(){
	    $this->db->query("SET sql_mode=''");
	
	}
	
}
