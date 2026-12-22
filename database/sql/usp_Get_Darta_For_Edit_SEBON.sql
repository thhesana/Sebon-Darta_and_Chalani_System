/*
 * dbo.usp_Get_Darta_For_Edit_SEBON
 * ---------------------------------------------------------------------------
 * Returns one Darta record for the edit screen, with its fiscal year name and
 * RowHash (dbo.fn_Get_Darta_Edit_Hash). The screen sends RowHash back to
 * usp_Update_Darta_SEBON, which refuses the save if the record changed since
 * it was read. Returns no row when the record does not exist.
 *
 * ACID: read-only; no locks are held after the call.
 * Error numbers: none.
 */
CREATE PROCEDURE dbo.usp_Get_Darta_For_Edit_SEBON
    @Darta_SEBON_ID INT
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        d.Darta_SEBON_ID,
        d.DARTA_NUMBER,
        d.DARTA_MITI,
        d.DARTA_PATRA_SANKHYA,
        d.DARTA_PATRA_MITI,
        d.OfficeList_id,
        d.darta_subject,
        d.fiscal_year_master_id,
        d.createon,
        f.fy,
        dbo.fn_Get_Darta_Edit_Hash(
            d.fiscal_year_master_id, d.DARTA_NUMBER, d.DARTA_MITI,
            d.DARTA_PATRA_SANKHYA, d.DARTA_PATRA_MITI, d.OfficeList_id, d.darta_subject
        ) AS RowHash
    FROM dbo.Darta_SEBON d
    LEFT JOIN dbo.fiscal_year_master f
           ON f.fiscal_year_master_id = d.fiscal_year_master_id
    WHERE d.Darta_SEBON_ID = @Darta_SEBON_ID;
END
